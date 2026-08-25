<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Services\CompanyContext;

class PropertyPolicy
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function viewAny(User $user): bool
    {
        return $this->companyContext->current() !== null;
    }

    public function view(User $user, Property $property): bool
    {
        return $property->company_id === $this->companyContext->current()?->id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Property $property): bool
    {
        return $this->view($user, $property);
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->view($user, $property);
    }
}
