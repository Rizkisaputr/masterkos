<?php

namespace App\Services;

use App\Enums\DepositStatus;
use App\Models\Deposit;
use Illuminate\Support\Facades\DB;

class DepositService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query(){ $id=$this->companyContext->current()?->id??abort(403); return Deposit::query()->whereHas('rentalContract.property',fn($q)=>$q->where('company_id',$id)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
            ->with(['tenant', 'rentalContract', 'room', 'paymentMethod'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('deposit_number', 'like', "%{$s}%")
                  ->orWhereHas('tenant', fn($q) => $q->where('name', 'like', "%{$s}%"));
            }))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Deposit
    {
        return $this->query()->with(['tenant', 'rentalContract', 'room', 'paymentMethod', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Deposit
    {
        return DB::transaction(function () use ($data) {
            $this->validateOwnership($data);
            $data['deposit_number'] = $data['deposit_number'] ?? 'DEP-' . strtoupper(uniqid());
            return Deposit::create($data);
        });
    }

    public function update(int $id, array $data): Deposit
    {
        return DB::transaction(function () use ($id, $data) {
            $deposit = $this->query()->findOrFail($id); $this->validateOwnership($data);
            $deposit->update($data);
            return $deposit->fresh();
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function refund(int $id, array $data): Deposit
    {
        return DB::transaction(function () use ($id, $data) {
            $deposit = $this->query()->lockForUpdate()->findOrFail($id);
            $deduction = $data['deduction_amount'] ?? 0;
            $refundAmount = $deposit->amount - $deduction;
            $deposit->update([
                'status' => DepositStatus::FullyRefunded,
                'deduction_amount' => $deduction,
                'refund_amount' => max(0, $refundAmount),
                'refund_date' => $data['refund_date'] ?? now(),
                'notes' => $data['notes'] ?? $deposit->notes,
            ]);
            return $deposit->fresh();
        });
    }

    public function getTenantDeposits(int $tenantId)
    {
        return $this->query()->with(['room'])->where('tenant_id', $tenantId)->latest()->get();
    }
    public function getOptions():array { $id=$this->companyContext->current()?->id??abort(403); return ['tenants'=>\App\Models\Tenant::where('company_id',$id)->get(['id','name']),'contracts'=>\App\Models\RentalContract::whereHas('property',fn($q)=>$q->where('company_id',$id))->get(['id','tenant_id','room_id','contract_number']),'rooms'=>\App\Models\Room::whereHas('property',fn($q)=>$q->where('company_id',$id))->get(['id','name']),'paymentMethods'=>\App\Models\PaymentMethod::where('company_id',$id)->where('is_active',true)->get(['id','name'])]; }
    private function validateOwnership(array $data):void { $id=$this->companyContext->current()?->id??abort(403); $c=\App\Models\RentalContract::whereHas('property',fn($q)=>$q->where('company_id',$id))->findOrFail($data['rental_contract_id']); if($c->tenant_id!=(int)$data['tenant_id']||$c->room_id!=(int)$data['room_id']||!\App\Models\PaymentMethod::where('company_id',$id)->whereKey($data['payment_method_id'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['rental_contract_id'=>'Kontrak, penghuni, kamar, dan metode pembayaran tidak sesuai.']); }
}
