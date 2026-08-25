<?php

namespace App\Services;

use App\Enums\CompanyMembershipStatus;
use App\Enums\CompanyStatus;
use App\Enums\FeatureStatus;
use App\Enums\PlanAssignmentStatus;
use App\Enums\PlanStatus;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlatformCompanyService
{
    public function __construct(private readonly EffectiveFeatureService $effectiveFeatures) {}

    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return Company::query()
            ->with(['planAssignment.plan:id,key,name,status'])
            ->withCount([
                'memberships as active_members_count' => fn ($query) => $query->where('status', CompanyMembershipStatus::Active->value),
                'properties',
            ])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('owner_name', 'like', "%{$search}%")
                        ->orWhereHas('memberships.user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['plan_id'] ?? null, fn ($query, $planId) => $query->whereHas('planAssignment', fn ($assignment) => $assignment->where('plan_id', $planId)->where('status', PlanAssignmentStatus::Active->value)))
            ->orderBy('name')
            ->paginate(min(max($perPage, 15), 25))
            ->withQueryString();
    }

    public function detail(Company $company): array
    {
        $company->load([
            'planAssignment.plan.features:id,key,name,module,status',
            'featureOverrides.feature:id,key,name',
            'memberships' => fn ($query) => $query->orderByDesc('is_default')->orderBy('id'),
        ])->loadCount('properties');

        $membershipUsers = User::withTrashed()
            ->whereIn('id', $company->memberships->pluck('user_id'))
            ->get(['id', 'name', 'email', 'is_active', 'deleted_at'])
            ->keyBy('id');
        $membershipPayload = $company->memberships->map(function (CompanyUser $membership) use ($membershipUsers) {
            $user = $membershipUsers->get($membership->user_id);

            return [
                ...$membership->attributesToArray(),
                'user' => $user?->only(['id', 'name', 'email', 'is_active', 'deleted_at']),
            ];
        })->values()->all();

        $effectiveKeys = $this->effectiveFeatures->getEnabledFeaturesFor($company)->flip();
        $planKeys = ($company->planAssignment?->plan?->features ?? collect())->pluck('key')->flip();
        $overrides = $company->featureOverrides->keyBy('feature_id');

        $features = Feature::query()->with('dependencies:id,key,name')->orderBy('sort_order')->orderBy('name')->get()
            ->map(function (Feature $feature) use ($effectiveKeys, $planKeys, $overrides) {
                $override = $overrides->get($feature->id);
                return [
                    'id' => $feature->id,
                    'key' => $feature->key,
                    'name' => $feature->name,
                    'module' => $feature->module,
                    'status' => $feature->status->value,
                    'plan_enabled' => $planKeys->has($feature->key),
                    'override' => $override ? (bool) $override->enabled : null,
                    'override_reason' => $override?->reason,
                    'effective' => $effectiveKeys->has($feature->key),
                    'dependencies' => $feature->dependencies->map->only(['id', 'key', 'name'])->values(),
                ];
            });

        $companyPayload = $company->toArray();
        $companyPayload['memberships'] = $membershipPayload;

        return ['company' => $companyPayload, 'features' => $features];
    }

    public function activePlans() { return Plan::query()->where('status', PlanStatus::Active->value)->orderBy('sort_order')->get(['id', 'key', 'name']); }

    public function activeUsers()
    {
        return User::query()->where('is_active', true)->orderBy('name')->limit(200)->get(['id', 'name', 'email']);
    }

    public function create(array $data, User $actor): Company
    {
        return DB::transaction(function () use ($data, $actor) {
            $owner = User::query()->findOrFail($data['owner_user_id']);
            $company = Company::create([
                'name' => $data['name'],
                'code' => $data['code'],
                'slug' => $data['slug'],
                'status' => $data['status'],
                'owner_name' => $owner->name,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            CompanyUser::create([
                'company_id' => $company->id,
                'user_id' => $owner->id,
                'membership_type' => 'customer',
                'status' => CompanyMembershipStatus::Active->value,
                'is_default' => ! $owner->companyMemberships()->where('status', CompanyMembershipStatus::Active->value)->exists(),
                'assigned_by' => $actor->id,
                'joined_at' => now(),
            ]);

            CompanyPlanAssignment::create([
                'company_id' => $company->id,
                'plan_id' => $data['plan_id'],
                'status' => PlanAssignmentStatus::Active->value,
                'starts_at' => $data['starts_at'] ?? now(),
                'ends_at' => $data['ends_at'] ?? null,
                'assigned_by' => $actor->id,
            ]);

            setPermissionsTeamId($company->id);
            try {
                $owner->unsetRelation('roles')->unsetRelation('permissions')->assignRole('owner');
            } finally {
                setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
                $owner->unsetRelation('roles')->unsetRelation('permissions');
            }

            return $company;
        });
    }

    public function availableUsers(Company $company)
    {
        return User::query()->where('is_active', true)->whereDoesntHave('companyMemberships', fn ($query) => $query->where('company_id', $company->id))
            ->orderBy('name')->limit(200)->get(['id', 'name', 'email']);
    }

    public function assignPlan(Company $company, array $data, User $actor): void
    {
        DB::transaction(function () use ($company, $data, $actor) {
            CompanyPlanAssignment::updateOrCreate(['company_id' => $company->id], [
                'plan_id' => $data['plan_id'],
                'status' => PlanAssignmentStatus::Active->value,
                'starts_at' => $data['starts_at'] ?? now(),
                'ends_at' => $data['ends_at'] ?? null,
                'assigned_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function setOverride(Company $company, array $data, User $actor): void
    {
        DB::transaction(function () use ($company, $data, $actor) {
            $override = CompanyFeatureOverride::updateOrCreate(
                ['company_id' => $company->id, 'feature_id' => $data['feature_id']],
                ['enabled' => $data['enabled'], 'reason' => $data['reason'] ?? null, 'set_by' => $actor->id],
            );

            if ($override->enabled && ! $this->effectiveFeatures->getEnabledFeaturesFor($company)->contains($override->feature->key)) {
                $effective = $this->effectiveFeatures->getEnabledFeaturesFor($company);
                $missing = $override->feature->dependencies()->whereNotIn('features.key', $effective)->pluck('features.name')->all();
                throw ValidationException::withMessages([
                    'enabled' => 'Feature tidak dapat diaktifkan. Dependency yang belum efektif: '.implode(', ', $missing ?: ['dependency terkait']),
                ]);
            }
        });
    }

    public function removeOverride(Company $company, Feature $feature): void
    {
        DB::transaction(fn () => CompanyFeatureOverride::query()->where('company_id', $company->id)->where('feature_id', $feature->id)->delete());
    }

    public function addMembership(Company $company, array $data, User $actor): void
    {
        DB::transaction(function () use ($company, $data, $actor) {
            if (! empty($data['is_default'])) {
                CompanyUser::query()->where('user_id', $data['user_id'])->update(['is_default' => false]);
            }
            CompanyUser::create([
                'company_id' => $company->id, 'user_id' => $data['user_id'],
                'membership_type' => $data['membership_type'], 'status' => CompanyMembershipStatus::Active->value,
                'is_default' => (bool) ($data['is_default'] ?? false), 'assigned_by' => $actor->id, 'joined_at' => now(),
            ]);
        });
    }

    public function updateMembership(Company $company, CompanyUser $membership, array $data): void
    {
        abort_unless($membership->company_id === $company->id, 404);
        DB::transaction(function () use ($membership, $data) {
            if (! empty($data['is_default'])) {
                CompanyUser::query()->where('user_id', $membership->user_id)->whereKeyNot($membership->id)->update(['is_default' => false]);
            }
            $membership->update([
                'membership_type' => $data['membership_type'], 'status' => $data['status'],
                'is_default' => $data['status'] === CompanyMembershipStatus::Active->value && (bool) ($data['is_default'] ?? false),
                'revoked_at' => $data['status'] === CompanyMembershipStatus::Revoked->value ? now() : null,
            ]);
        });
    }
}
