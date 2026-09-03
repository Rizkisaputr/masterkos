<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\ReminderEventStatus;
use App\Enums\TenantStatus;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\BillReminderEvent;
use App\Models\RentalContract;
use App\Enums\ContractStatus;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillService
{
    private const GENERATION_LEAD_DAYS = 7;

    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly BillingScheduleCalculator $scheduleCalculator,
    ) {}
    private function query() { $id=$this->companyContext->current()?->id??abort(403); return Bill::query()->whereHas('property',fn($q)=>$q->where('company_id',$id)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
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
        return $this->query()->with(['tenant', 'rentalContract', 'property', 'room', 'billItems.billCategory', 'payments'])->findOrFail($id);
    }

    public function create(array $data): Bill
    {
        return DB::transaction(function () use ($data) {
            $context = $this->resolveTenantContext((int) $data['tenant_id']);
            $contract = RentalContract::query()->lockForUpdate()->findOrFail($context['contract']['id']);
            if ($contract->next_due_date?->toDateString() !== $context['due_date']) {
                throw ValidationException::withMessages([
                    'tenant_id' => 'Jadwal tagihan berubah. Muat ulang form sebelum menyimpan.',
                ]);
            }
            $duplicate = Bill::withTrashed()
                ->where('rental_contract_id', $context['contract']['id'])
                ->whereDate('billing_period_start', $context['billing_period_start'])
                ->whereDate('billing_period_end', $context['billing_period_end'])
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'tenant_id' => 'Tagihan untuk kontrak dan periode ini sudah tersedia.',
                ]);
            }

            $data = array_merge($data, [
                'rental_contract_id' => $context['contract']['id'],
                'property_id' => $context['property']['id'],
                'room_id' => $context['room']['id'],
                'billing_period_start' => $context['billing_period_start'],
                'billing_period_end' => $context['billing_period_end'],
                'bill_date' => $context['bill_date'],
                'due_date' => $context['due_date'],
            ]);
            $data['bill_number'] = $data['bill_number'] ?? 'BILL-' . strtoupper(uniqid());
            $data['total_amount'] = ($data['subtotal'] ?? 0) - ($data['discount'] ?? 0) + ($data['late_fee'] ?? 0);
            $data['remaining_amount'] = $data['total_amount'] - ($data['paid_amount'] ?? 0);
            $bill = Bill::create($data);
            $nextDueDate = $this->scheduleCalculator->advance(
                $contract->billing_anchor_date,
                $contract->next_due_date,
                (int) $contract->billing_interval_months,
            );
            $contract->update(['next_due_date' => $nextDueDate->toDateString()]);

            return $bill;
        });
    }

    public function resolveTenantContext(int $tenantId): array
    {
        $company = $this->companyContext->current() ?? abort(403);
        $tenant = Tenant::query()->where('company_id', $company->id)->findOrFail($tenantId);
        $contracts = RentalContract::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', ContractStatus::Active)
            ->whereHas('property', fn ($query) => $query->where('company_id', $company->id))
            ->whereHas('room')
            ->with(['property:id,company_id,name', 'room:id,property_id,code,name'])
            ->limit(2)
            ->get();

        if ($contracts->isEmpty()) {
            throw ValidationException::withMessages(['tenant_id' => 'Penghuni ini tidak memiliki kontrak sewa aktif.']);
        }
        if ($contracts->count() > 1) {
            throw ValidationException::withMessages([
                'tenant_id' => 'Ditemukan lebih dari satu kontrak aktif untuk penghuni ini. Silakan periksa data kontrak.',
            ]);
        }

        $contract = $contracts->first();
        if (! $this->scheduleCalculator->isComplete($contract)) {
            throw ValidationException::withMessages([
                'tenant_id' => 'Jadwal tagihan kontrak aktif belum lengkap. Silakan lengkapi billing anchor, interval, dan jatuh tempo berikutnya.',
            ]);
        }

        $timezone = $company->timezone ?: 'Asia/Jakarta';
        $dueDate = CarbonImmutable::createFromFormat('Y-m-d', $contract->next_due_date->toDateString(), $timezone);
        $interval = $this->scheduleCalculator->intervalMonths($contract);
        $periodEnd = $this->scheduleCalculator->periodEnd($contract->billing_anchor_date, $dueDate, $interval);

        return [
            'tenant' => ['id' => $tenant->id, 'name' => $tenant->name],
            'contract' => ['id' => $contract->id, 'contract_number' => $contract->contract_number],
            'property' => ['id' => $contract->property->id, 'name' => $contract->property->name],
            'room' => ['id' => $contract->room->id, 'code' => $contract->room->code, 'name' => $contract->room->name ?: $contract->room->code],
            'billing_period_start' => $dueDate->toDateString(),
            'billing_period_end' => $periodEnd->toDateString(),
            'bill_date' => CarbonImmutable::now($timezone)->toDateString(),
            'due_date' => $dueDate->toDateString(),
            'suggested_subtotal' => (string) $contract->rental_price,
        ];
    }

    public function update(int $id, array $data): Bill
    {
        return DB::transaction(function () use ($id, $data) {
            $bill = $this->query()->findOrFail($id);
            $this->validateOwnership($data);
            $data['total_amount'] = ($data['subtotal'] ?? $bill->subtotal) - ($data['discount'] ?? $bill->discount) + ($data['late_fee'] ?? $bill->late_fee);
            $data['remaining_amount'] = $data['total_amount'] - ($data['paid_amount'] ?? $bill->paid_amount);
            $oldDueDate = $bill->due_date?->toDateString();
            $bill->update($data);

            $newDueDate = $bill->due_date?->toDateString();
            if ($oldDueDate !== $newDueDate) {
                BillReminderEvent::query()
                    ->where('bill_id', $bill->id)
                    ->where('due_date', $oldDueDate)
                    ->whereIn('status', [ReminderEventStatus::Pending, ReminderEventStatus::Failed])
                    ->update([
                        'status' => ReminderEventStatus::Cancelled,
                        'failure_reason' => 'Jatuh tempo tagihan telah dikoreksi.',
                    ]);

                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'bill_due_date_corrected',
                    'module' => 'bills',
                    'record_id' => $bill->id,
                    'old_values' => ['due_date' => $oldDueDate],
                    'new_values' => ['due_date' => $newDueDate],
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'created_at' => now(),
                ]);
            }
            return $bill->fresh();
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function generateMonthly(): array
    {
        return $this->generateMonthlyForCompany($this->companyContext->current()?->id ?? abort(403));
    }

    public function generateMonthlyForCompany(int $companyId): array
    {
        $company = \App\Models\Company::query()->findOrFail($companyId);
        $businessDate = CarbonImmutable::now($company->timezone ?: 'Asia/Jakarta')->startOfDay();

        return $this->generateForCompany($company, $businessDate)['generated'];
    }

    /** @return array{generated: array<int, int>, unresolved: array<int, int>, skipped: int} */
    public function generateForCompany(\App\Models\Company $company, ?CarbonImmutable $businessDate = null): array
    {
        $businessDate ??= CarbonImmutable::now($company->timezone ?: 'Asia/Jakarta')->startOfDay();
        $contractIds = RentalContract::query()
            ->whereHas('property', fn ($query) => $query->where('company_id', $company->id))
            ->whereIn('status', ['active', 'expiring'])
            ->whereHas('tenant', fn ($query) => $query->where('status', TenantStatus::Active))
            ->pluck('id');

        $result = ['generated' => [], 'unresolved' => [], 'skipped' => 0];

        foreach ($contractIds as $contractId) {
            $outcome = $this->generateScheduledBill((int) $contractId, $company->id, $businessDate);
            if ($outcome['status'] === 'generated') {
                $result['generated'][] = $outcome['bill_id'];
            } elseif ($outcome['status'] === 'unresolved') {
                $result['unresolved'][] = (int) $contractId;
            } else {
                $result['skipped']++;
            }
        }

        return $result;
    }

    /** @return array{status: string, bill_id?: int} */
    private function generateScheduledBill(int $contractId, int $companyId, CarbonImmutable $businessDate): array
    {
        try {
            return DB::transaction(function () use ($contractId, $companyId, $businessDate) {
                $contract = RentalContract::query()
                    ->whereHas('property', fn ($query) => $query->where('company_id', $companyId))
                    ->lockForUpdate()
                    ->findOrFail($contractId);

                if (! $this->scheduleCalculator->isComplete($contract)) {
                    return ['status' => 'unresolved'];
                }

                $timezone = $businessDate->getTimezone()->getName();
                $dueDate = CarbonImmutable::createFromFormat('Y-m-d', $contract->next_due_date->toDateString(), $timezone)->startOfDay();
                if ($contract->end_date !== null && $dueDate->greaterThan($contract->end_date)) {
                    return ['status' => 'contract_ended'];
                }
                if ($dueDate->toDateString() > $businessDate->addDays(self::GENERATION_LEAD_DAYS)->toDateString()) {
                    return ['status' => 'not_due'];
                }

                $interval = $this->scheduleCalculator->intervalMonths($contract);
                $periodStart = $dueDate;
                $periodEnd = $this->scheduleCalculator->periodEnd($contract->billing_anchor_date, $dueDate, $interval);
                $nextDueDate = $this->scheduleCalculator->advance($contract->billing_anchor_date, $dueDate, $interval);

                $existing = Bill::withTrashed()
                    ->where('rental_contract_id', $contract->id)
                    ->whereDate('billing_period_start', $periodStart)
                    ->whereDate('billing_period_end', $periodEnd)
                    ->first();

                if ($existing) {
                    $contract->update(['next_due_date' => $nextDueDate->toDateString()]);
                    return ['status' => 'already_exists', 'bill_id' => $existing->id];
                }

                $bill = Bill::create([
                    'bill_number' => sprintf('BILL-%d-%s', $contract->id, $periodStart->format('Ymd')),
                    'tenant_id' => $contract->tenant_id,
                    'rental_contract_id' => $contract->id,
                    'property_id' => $contract->property_id,
                    'room_id' => $contract->room_id,
                    'billing_period_start' => $periodStart->toDateString(),
                    'billing_period_end' => $periodEnd->toDateString(),
                    'bill_date' => $businessDate->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'subtotal' => $contract->rental_price,
                    'discount' => 0,
                    'late_fee' => 0,
                    'total_amount' => $contract->rental_price,
                    'paid_amount' => 0,
                    'remaining_amount' => $contract->rental_price,
                    'status' => $dueDate->lessThan($businessDate) ? BillStatus::Overdue : BillStatus::Unpaid,
                    'created_by' => $contract->created_by,
                ]);

                $contract->update(['next_due_date' => $nextDueDate->toDateString()]);
                ActivityLog::create([
                    'user_id' => $contract->created_by,
                    'action' => 'bill_generated',
                    'module' => 'bills',
                    'record_id' => $bill->id,
                    'new_values' => [
                        'rental_contract_id' => $contract->id,
                        'due_date' => $dueDate->toDateString(),
                        'next_due_date' => $nextDueDate->toDateString(),
                    ],
                    'created_at' => now(),
                ]);

                return ['status' => 'generated', 'bill_id' => $bill->id];
            }, 3);
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                return ['status' => 'duplicate'];
            }
            throw $exception;
        }
    }

    public function getTenantBills(int $tenantId, array $filters = [])
    {
        return $this->query()->with(['property', 'room'])->where('tenant_id', $tenantId)
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15);
    }

    public function getOptions(): array
    {
        $id=$this->companyContext->current()?->id??abort(403);
        return ['tenants'=>\App\Models\Tenant::where('company_id',$id)->orderBy('name')->get(['id','name']), 'properties'=>\App\Models\Property::where('company_id',$id)->orderBy('name')->get(['id','name']), 'rooms'=>\App\Models\Room::whereHas('property',fn($q)=>$q->where('company_id',$id))->orderBy('name')->get(['id','property_id','name']), 'contracts'=>RentalContract::whereHas('property',fn($q)=>$q->where('company_id',$id))->orderBy('contract_number')->get(['id','tenant_id','property_id','room_id','contract_number'])];
    }
    public function getCreateOptions(): array
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return ['tenants' => Tenant::query()->where('company_id', $companyId)->orderBy('name')->get(['id', 'name'])];
    }
    private function validateOwnership(array $data): void
    {
        $id=$this->companyContext->current()?->id??abort(403); $contract=RentalContract::whereHas('property',fn($q)=>$q->where('company_id',$id))->findOrFail($data['rental_contract_id']);
        if($contract->tenant_id!=(int)$data['tenant_id']||$contract->property_id!=(int)$data['property_id']||$contract->room_id!=(int)$data['room_id']) throw \Illuminate\Validation\ValidationException::withMessages(['rental_contract_id'=>'Kontrak, penghuni, properti, dan kamar tidak sesuai.']);
    }
}
