<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PaymentMethod;

class PaymentMethodService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = PaymentMethod::query();
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('code', 'like', "%{$filters['search']}%");
            });
        }
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): PaymentMethod
    {
        return PaymentMethod::findOrFail($id);
    }

    public function create(array $data): PaymentMethod
    {
        return PaymentMethod::create($data);
    }

    public function update(int $id, array $data): PaymentMethod
    {
        $paymentMethod = PaymentMethod::findOrFail($id);
        $paymentMethod->update($data);
        return $paymentMethod->fresh();
    }

    public function delete(int $id): void
    {
        $paymentMethod = PaymentMethod::findOrFail($id);
        $paymentMethod->delete();
    }

    public function getActiveList(): array
    {
        return PaymentMethod::where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
