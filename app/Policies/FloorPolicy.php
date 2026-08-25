<?php

namespace App\Policies;

use App\Models\Floor;
use App\Models\User;
use App\Services\CompanyContext;

class FloorPolicy
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function viewAny(User $user): bool
    {
        return $this->companyContext->current() !== null;
    }

    public function view(User $user, Floor $floor): bool
    {
        return $floor->building()->whereHas('property', fn ($query) => $query
            ->where('company_id', $this->companyContext->current()?->id))->exists();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Floor $floor): bool
    {
        return $this->view($user, $floor);
    }

    public function delete(User $user, Floor $floor): bool
    {
        return $this->view($user, $floor);
    }
}
