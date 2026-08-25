<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;
use App\Services\CompanyContext;

class RoomPolicy
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function viewAny(User $user): bool
    {
        return $this->companyContext->current() !== null;
    }

    public function view(User $user, Room $room): bool
    {
        return $room->property()->where('company_id', $this->companyContext->current()?->id)->exists();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Room $room): bool
    {
        return $this->view($user, $room);
    }

    public function delete(User $user, Room $room): bool
    {
        return $this->view($user, $room);
    }
}
