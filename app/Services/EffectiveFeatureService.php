<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\FeatureStatus;
use App\Enums\PlanAssignmentStatus;
use App\Enums\PlanStatus;
use App\Models\Feature;
use Illuminate\Support\Collection;
use LogicException;

class EffectiveFeatureService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function hasFeature(string $key): bool
    {
        return $this->getEnabledFeatures()->contains($key);
    }

    /** @return Collection<int, string> */
    public function getEnabledFeatures(): Collection
    {
        return $this->getFeatures()->pluck('key')->values();
    }

    /** @return Collection<int, Feature> */
    public function getFeatures(): Collection
    {
        $company = $this->companyContext->current();
        return $company ? $this->getFeaturesFor($company) : collect();
    }

    public function getEnabledFeaturesFor(\App\Models\Company $company): Collection
    {
        return $this->getFeaturesFor($company)->pluck('key')->values();
    }

    /** @return Collection<int, Feature> */
    public function getFeaturesFor(\App\Models\Company $company): Collection
    {
        $company->refresh();
        if ($company->status !== CompanyStatus::Active) {
            return collect();
        }

        $assignment = $company->planAssignment()->with('plan.features')->first();
        if (! $assignment
            || $assignment->status !== PlanAssignmentStatus::Active
            || $assignment->plan->status !== PlanStatus::Active
            || ($assignment->starts_at && $assignment->starts_at->isFuture())
            || ($assignment->ends_at && $assignment->ends_at->isPast())) {
            return collect();
        }

        $features = Feature::query()->with('dependencies:id,key,status')->get();
        $this->assertAcyclic($features);

        $activeById = $features->filter(fn (Feature $feature) => $feature->status === FeatureStatus::Active)->keyBy('id');
        $enabledIds = $assignment->plan->features
            ->filter(fn (Feature $feature) => $feature->status === FeatureStatus::Active)
            ->pluck('id')->flip();

        foreach ($company->featureOverrides()->get() as $override) {
            if ($override->enabled && $activeById->has($override->feature_id)) {
                $enabledIds->put($override->feature_id, true);
            } else {
                $enabledIds->forget($override->feature_id);
            }
        }

        do {
            $changed = false;
            foreach ($enabledIds->keys() as $featureId) {
                $feature = $activeById->get($featureId);
                if (! $feature || $feature->dependencies->contains(fn (Feature $dependency) => ! $enabledIds->has($dependency->id))) {
                    $enabledIds->forget($featureId);
                    $changed = true;
                }
            }
        } while ($changed);

        return $activeById->filter(fn (Feature $feature) => $enabledIds->has($feature->id))
            ->sortBy(fn (Feature $feature) => sprintf('%010d:%s', $feature->sort_order, $feature->key))->values();
    }

    private function assertAcyclic(Collection $features): void
    {
        $byId = $features->keyBy('id');
        $visiting = [];
        $visited = [];

        $visit = function (int $featureId) use (&$visit, &$visiting, &$visited, $byId): void {
            if (isset($visiting[$featureId])) {
                throw new LogicException('Circular feature dependency configuration detected.');
            }
            if (isset($visited[$featureId])) {
                return;
            }

            $visiting[$featureId] = true;
            foreach ($byId->get($featureId)?->dependencies ?? [] as $dependency) {
                $visit($dependency->id);
            }
            unset($visiting[$featureId]);
            $visited[$featureId] = true;
        };

        foreach ($byId->keys() as $featureId) {
            $visit($featureId);
        }
    }
}
