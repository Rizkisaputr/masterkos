<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\ContractStatus;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\Tenant;
use Illuminate\Validation\ValidationException;

class PaymentTenantContextService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function resolve(int $tenantId): array
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        $tenant = Tenant::query()
            ->where('company_id', $companyId)
            ->whereKey($tenantId)
            ->firstOrFail();

        $contracts = RentalContract::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', ContractStatus::Active)
            ->whereHas('property', fn ($query) => $query->where('company_id', $companyId))
            ->whereHas('room')
            ->with(['property:id,company_id,name', 'room:id,property_id,code,name'])
            ->limit(2)
            ->get();

        if ($contracts->isEmpty()) {
            throw ValidationException::withMessages([
                'tenant_id' => 'Penghuni ini tidak memiliki kontrak sewa aktif.',
            ]);
        }
        if ($contracts->count() > 1) {
            throw ValidationException::withMessages([
                'tenant_id' => 'Ditemukan lebih dari satu kontrak aktif untuk penghuni ini. Silakan periksa data kontrak.',
            ]);
        }

        $contract = $contracts->first();
        $bills = Bill::query()
            ->where('tenant_id', $tenant->id)
            ->where('rental_contract_id', $contract->id)
            ->where('property_id', $contract->property_id)
            ->where('room_id', $contract->room_id)
            ->whereIn('status', [BillStatus::Unpaid, BillStatus::Partial, BillStatus::Overdue])
            ->where('remaining_amount', '>', 0)
            ->orderBy('due_date')
            ->get(['id', 'bill_number', 'due_date', 'remaining_amount', 'status']);

        return $this->serialize($tenant, $contract, $bills);
    }

    public function resolveForPayment(Payment $payment): array
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        $payment->loadMissing([
            'tenant:id,company_id,name',
            'bill.rentalContract.property:id,company_id,name',
            'bill.rentalContract.room:id,property_id,code,name',
        ]);

        $bill = $payment->bill;
        $contract = $bill?->rentalContract;
        abort_unless(
            $payment->tenant
            && $payment->tenant->company_id === $companyId
            && $bill
            && $bill->tenant_id === $payment->tenant_id
            && $contract
            && $contract->tenant_id === $payment->tenant_id
            && $contract->property?->company_id === $companyId
            && $contract->property_id === $bill->property_id
            && $contract->room
            && $contract->room_id === $bill->room_id,
            404
        );

        return $this->serialize($payment->tenant, $contract, [$bill]);
    }

    public function validateOutstandingBill(array $context, int $billId): Bill
    {
        $bill = collect($context['bills'])->firstWhere('id', $billId);
        if (! $bill) {
            throw ValidationException::withMessages([
                'bill_id' => 'Tagihan tidak valid atau tidak lagi memiliki sisa pembayaran.',
            ]);
        }

        return Bill::query()->findOrFail($billId);
    }

    private function serialize(Tenant $tenant, RentalContract $contract, iterable $bills): array
    {
        return [
            'tenant' => ['id' => $tenant->id, 'name' => $tenant->name],
            'contract' => ['id' => $contract->id, 'contract_number' => $contract->contract_number],
            'property' => ['id' => $contract->property->id, 'name' => $contract->property->name],
            'room' => [
                'id' => $contract->room->id,
                'name' => $contract->room->name ?: $contract->room->code,
                'code' => $contract->room->code,
            ],
            'bills' => collect($bills)->map(fn (Bill|array $bill) => $bill instanceof Bill ? [
                'id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'due_date' => $bill->due_date?->toDateString(),
                'remaining_amount' => (string) $bill->remaining_amount,
                'status' => $bill->status->value,
            ] : $bill)->values()->all(),
        ];
    }
}
