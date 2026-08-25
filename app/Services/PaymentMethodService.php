<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PaymentMethod;

class PaymentMethodService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query(){ return PaymentMethod::query()->where('company_id',$this->companyContext->current()?->id??abort(403)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query();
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
        return $this->query()->findOrFail($id);
    }

    public function create(array $data): PaymentMethod
    {
        $data['company_id']=$this->companyContext->current()?->id??abort(403); return PaymentMethod::create($data);
    }

    public function update(int $id, array $data): PaymentMethod
    {
        $paymentMethod = $this->query()->findOrFail($id);
        $paymentMethod->update($data);
        return $paymentMethod->fresh();
    }

    public function delete(int $id): void
    {
        $paymentMethod = $this->query()->findOrFail($id);
        $paymentMethod->delete();
    }

    public function getActiveList(): array
    {
        return $this->query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
