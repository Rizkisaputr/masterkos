<?php

namespace App\Policies;

use App\Enums\TargetType;
use App\Models\Announcement;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TenantPortalContext;

class AnnouncementPolicy
{
    public function __construct(private CompanyContext $companyContext) {}

    public function viewAny(User $user): bool { return (bool) $this->companyContext->current(); }
    public function view(User $user, Announcement $announcement): bool { return $announcement->company_id === $this->companyContext->current()?->id; }
    public function create(User $user): bool { return $this->viewAny($user); }
    public function update(User $user, Announcement $announcement): bool { return $this->view($user, $announcement); }
    public function delete(User $user, Announcement $announcement): bool { return $this->view($user, $announcement); }

    public function viewPortal(User $user, Announcement $announcement): bool
    {
        $tenant = app(TenantPortalContext::class)->currentTenant();
        if (! $tenant || $tenant->user_id !== $user->id || $announcement->company_id !== $tenant->company_id) {
            return false;
        }

        if ($announcement->target_type === TargetType::All) {
            return true;
        }

        if ($announcement->target_type === TargetType::Tenant) {
            return $announcement->tenant_id === $tenant->id;
        }

        return $tenant->rentalContracts()->active()->where(function ($query) use ($announcement): void {
            match ($announcement->target_type) {
                TargetType::Property => $query->where('property_id', $announcement->property_id),
                TargetType::Room => $query->where('room_id', $announcement->room_id),
                TargetType::Building => $query->whereHas('room', fn ($room) => $room->where('building_id', $announcement->building_id)),
                TargetType::Floor => $query->whereHas('room', fn ($room) => $room->where('floor_id', $announcement->floor_id)),
                default => $query->whereRaw('1 = 0'),
            };
        })->exists();
    }
}
