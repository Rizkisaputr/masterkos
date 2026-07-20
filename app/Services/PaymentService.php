<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\Payment;
use App\Notifications\PaymentConfirmedNotification;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return Payment::query()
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
        return Payment::with(['bill', 'tenant', 'paymentMethod', 'verifiedBy', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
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
            $payment = Payment::findOrFail($id);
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
            $payment = Payment::findOrFail($id);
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
            $payment = Payment::findOrFail($id);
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
            $admins = \App\Models\User::role(['superadmin', 'owner', 'admin'])->where('is_active', true)->get();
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
            $payment = Payment::findOrFail($id);
            $payment->update([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
            ]);
            return $payment->fresh();
        });
    }

    private function syncBillPaidAmount(int $billId): void
    {
        $bill = Bill::find($billId);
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
}
