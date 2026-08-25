<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\Payment;
use App\Notifications\PaymentConfirmedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly PaymentTenantContextService $tenantContext,
    ) {}
    private function query(){ $id=$this->companyContext->current()?->id??abort(403); return Payment::query()->whereHas('bill.property',fn($q)=>$q->where('company_id',$id)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
            ->with(['bill', 'tenant', 'paymentMethod', 'verifiedBy'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('payment_number', 'like', "%{$s}%")
                  ->orWhereHas('tenant', fn($q) => $q->where('name', 'like', "%{$s}%"));
            }))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Payment
    {
        return $this->query()->with(['bill', 'tenant', 'paymentMethod', 'verifiedBy', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $context = $this->tenantContext->resolve((int) $data['tenant_id']);
            $bill = $this->tenantContext->validateOutstandingBill($context, (int) $data['bill_id']);
            $this->validatePaymentMethod((int) $data['payment_method_id']);
            $this->validateAmount((float) $data['amount'], (float) $bill->remaining_amount);
            $data['tenant_id'] = $context['tenant']['id'];
            $data['bill_id'] = $bill->id;
            $data['payment_number'] = $data['payment_number'] ?? 'PAY-' . strtoupper(uniqid());
            $data['status'] = $data['status'] ?? PaymentStatus::Pending;
            $payment = Payment::create($data);

            if ($payment->bill_id) {
                $this->syncBillPaidAmount($payment->bill_id);
            }

            return $payment;
        });
    }

    public function update(int $id, array $data): Payment
    {
        return DB::transaction(function () use ($id, $data) {
            $payment = $this->query()->findOrFail($id);
            $this->tenantContext->resolveForPayment($payment);
            $bill = $payment->bill;
            $this->validatePaymentMethod((int) $data['payment_method_id']);
            $available = (float) $bill->remaining_amount
                + ($payment->status === PaymentStatus::Verified ? (float) $payment->amount : 0);
            $this->validateAmount((float) $data['amount'], $available);
            unset($data['tenant_id'], $data['bill_id']);
            $oldBillId = $payment->bill_id;
            $payment->update($data);

            if ($oldBillId) {
                $this->syncBillPaidAmount($oldBillId);
            }
            if ($payment->bill_id && $payment->bill_id !== $oldBillId) {
                $this->syncBillPaidAmount($payment->bill_id);
            }

            return $payment->fresh();
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $payment = $this->query()->findOrFail($id);
            $billId = $payment->bill_id;
            $payment->delete();
            if ($billId) {
                $this->syncBillPaidAmount($billId);
            }
        });
    }

    public function verify(int $id, int $userId): Payment
    {
        return DB::transaction(function () use ($id, $userId) {
            $payment = $this->query()->findOrFail($id);
            $payment->update([
                'status' => PaymentStatus::Verified,
                'verified_by' => $userId,
                'verified_at' => now(),
            ]);

            if ($payment->bill_id) {
                $this->syncBillPaidAmount($payment->bill_id);
            }

            $payment = $payment->fresh();

            // Notify admins
            $companyId = $this->companyContext->current()?->id ?? abort(403);
            $admins = \App\Models\User::query()->where('is_active', true)
                ->whereHas('companies', fn ($query) => $query->where('companies.id', $companyId)->where('company_users.status', 'active'))
                ->get();
            foreach ($admins as $admin) {
                $admin->notify(new PaymentConfirmedNotification($payment));
            }

            // Notify tenant if payment has a tenant relation
            if ($payment->tenant) {
                $payment->tenant->user?->notify(new PaymentConfirmedNotification($payment));
            }

            return $payment;
        });
    }

    public function reject(int $id, string $reason): Payment
    {
        return DB::transaction(function () use ($id, $reason) {
            $payment = $this->query()->findOrFail($id);
            $payment->update([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
            ]);
            return $payment->fresh();
        });
    }

    private function syncBillPaidAmount(int $billId): void
    {
        $bill = $this->billQuery()->find($billId);
        if (!$bill) return;

        $paidAmount = Payment::where('bill_id', $billId)
            ->where('status', PaymentStatus::Verified)
            ->sum('amount');

        $remaining = max(0, $bill->total_amount - $paidAmount);

        $status = match (true) {
            $paidAmount <= 0 => BillStatus::Unpaid,
            $remaining <= 0 => BillStatus::Paid,
            default => BillStatus::Partial,
        };

        $bill->update([
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remaining,
            'status' => $status,
        ]);
    }

    public function getOptions(): array
    { $id=$this->companyContext->current()?->id??abort(403); return ['tenants'=>\App\Models\Tenant::where('company_id',$id)->orderBy('name')->get(['id','name']), 'paymentMethods'=>\App\Models\PaymentMethod::where('company_id',$id)->where('is_active',true)->get(['id','name'])]; }
    public function resolveTenantContext(int $tenantId): array { return $this->tenantContext->resolve($tenantId); }
    public function resolveExistingContext(Payment $payment): array { return $this->tenantContext->resolveForPayment($payment); }
    private function billQuery(){ $id=$this->companyContext->current()?->id??abort(403); return Bill::whereHas('property',fn($q)=>$q->where('company_id',$id)); }
    private function validatePaymentMethod(int $methodId): void
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        if (! \App\Models\PaymentMethod::query()->where('company_id', $companyId)->where('is_active', true)->whereKey($methodId)->exists()) {
            throw ValidationException::withMessages(['payment_method_id' => 'Metode pembayaran tidak valid atau tidak aktif.']);
        }
    }
    private function validateAmount(float $amount, float $available): void
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal pembayaran harus lebih dari 0.']);
        }
        if ($amount > $available) {
            throw ValidationException::withMessages(['amount' => 'Nominal pembayaran tidak boleh melebihi sisa tagihan.']);
        }
    }
}
