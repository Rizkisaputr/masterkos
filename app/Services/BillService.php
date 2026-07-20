<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\TenantStatus;
use App\Models\Bill;
use App\Models\RentalContract;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class BillService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return Bill::query()
            ->with(['tenant', 'rentalContract', 'property', 'room'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('bill_number', 'like', "%{$s}%")
                  ->orWhereHas('tenant', fn($q) => $q->where('name', 'like', "%{$s}%"));
            }))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Bill
    {
        return Bill::with(['tenant', 'rentalContract', 'property', 'room', 'billItems.billCategory', 'payments'])->findOrFail($id);
    }

    public function create(array $data): Bill
    {
        return DB::transaction(function () use ($data) {
            $data['bill_number'] = $data['bill_number'] ?? 'BILL-' . strtoupper(uniqid());
            $data['total_amount'] = ($data['subtotal'] ?? 0) - ($data['discount'] ?? 0) + ($data['late_fee'] ?? 0);
            $data['remaining_amount'] = $data['total_amount'] - ($data['paid_amount'] ?? 0);
            return Bill::create($data);
        });
    }

    public function update(int $id, array $data): Bill
    {
        return DB::transaction(function () use ($id, $data) {
            $bill = Bill::findOrFail($id);
            $data['total_amount'] = ($data['subtotal'] ?? $bill->subtotal) - ($data['discount'] ?? $bill->discount) + ($data['late_fee'] ?? $bill->late_fee);
            $data['remaining_amount'] = $data['total_amount'] - ($data['paid_amount'] ?? $bill->paid_amount);
            $bill->update($data);
            return $bill->fresh();
        });
    }

    public function delete(int $id): void
    {
        Bill::findOrFail($id)->delete();
    }

    public function generateMonthly(): array
    {
        $generated = [];
        $contracts = RentalContract::where('status', 'active')
            ->whereIn('rental_cycle', ['monthly', 'quarterly', 'semiannual', 'annual'])
            ->whereHas('tenant', fn($q) => $q->where('status', TenantStatus::Active))
            ->get();

        foreach ($contracts as $contract) {
            $periodMonths = match ($contract->rental_cycle) {
                'monthly' => 1, 'quarterly' => 3, 'semiannual' => 6, 'annual' => 12, default => 1,
            };
            $periodStart = now()->startOfMonth();
            $periodEnd = now()->addMonths($periodMonths - 1)->endOfMonth();

            $existing = Bill::where('rental_contract_id', $contract->id)
                ->where('billing_period_start', $periodStart)
                ->exists();

            if ($existing) continue;

            $dueDay = $contract->due_day ?? min((int)now()->endOfMonth()->format('d'), 28);
            $dueDate = now()->startOfMonth()->addDays($dueDay - 1);

            $bill = Bill::create([
                'bill_number' => 'BILL-' . strtoupper(uniqid()),
                'tenant_id' => $contract->tenant_id,
                'rental_contract_id' => $contract->id,
                'property_id' => $contract->property_id,
                'room_id' => $contract->room_id,
                'billing_period_start' => $periodStart,
                'billing_period_end' => $periodEnd,
                'bill_date' => now(),
                'due_date' => $dueDate,
                'subtotal' => $contract->rental_price,
                'total_amount' => $contract->rental_price,
                'remaining_amount' => $contract->rental_price,
                'status' => BillStatus::Unpaid,
            ]);
            $generated[] = $bill->id;
        }

        return $generated;
    }

    public function getTenantBills(int $tenantId, array $filters = [])
    {
        return Bill::with(['property', 'room'])->where('tenant_id', $tenantId)
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15);
    }
}
