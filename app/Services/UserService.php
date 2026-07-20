<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = User::query()->with('roles', 'locations.property');

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('email', 'like', "%{$filters['search']}%")
                  ->orWhere('phone', 'like', "%{$filters['search']}%");
            });
        }

        if (isset($filters['role'])) {
            $query->role($filters['role']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): User
    {
        return User::with('roles', 'locations.property')->findOrFail($id);
    }

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $data['password'] = Hash::make($data['password']);

            $user = User::create($data);

            if (!empty($data['role'])) {
                $user->assignRole($data['role']);
            }

            if (!empty($data['locations'])) {
                foreach ($data['locations'] as $propertyId) {
                    UserLocation::create([
                        'user_id' => $user->id,
                        'property_id' => $propertyId,
                    ]);
                }
            }

            return $user->load('roles', 'locations.property');
        });
    }

    public function update(int $id, array $data): User
    {
        return DB::transaction(function () use ($id, $data) {
            $user = User::findOrFail($id);

            if (isset($data['password']) && !empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $user->update($data);

            if (isset($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            if (isset($data['locations'])) {
                $user->locations()->delete();
                foreach ($data['locations'] as $propertyId) {
                    UserLocation::create([
                        'user_id' => $user->id,
                        'property_id' => $propertyId,
                    ]);
                }
            }

            return $user->fresh()->load('roles', 'locations.property');
        });
    }

    public function delete(int $id): void
    {
        $user = User::findOrFail($id);
        $user->delete();
    }

    public function getActiveProperties(): array
    {
        return \App\Models\Property::where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }
}
