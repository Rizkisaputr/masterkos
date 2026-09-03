<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\ActivityLog;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalContractService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query()
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return RentalContract::query()->whereHas('property', fn ($q) => $q->where('company_id', $companyId));
    }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query()->with([
            'tenant:id,name', 'property:id,name', 'room:id,code,name',
            'createdBy:id,name', 'approvedBy:id,name'
        ]);
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('contract_number', 'like', "%{$filters['search']}%")
                  ->orWhereHas('tenant', fn($t) => $t->where('name', 'like', "%{$filters['search']}%"));
            });
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }
        if (!empty($filters['room_id'])) {
            $query->where('room_id', $filters['room_id']);
        }
        if (($filters['billing_schedule'] ?? null) === 'incomplete') {
            $query->where(function ($query) {
                $query->whereNull('billing_anchor_date')
                    ->orWhereNull('billing_interval_months')
                    ->orWhereNull('next_due_date');
            });
        }
        return $query->latest()->paginate($perPage);
    }

    public function incompleteBillingScheduleCount(): int
    {
        return $this->query()
            ->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring])
            ->where(function ($query) {
                $query->whereNull('billing_anchor_date')
                    ->orWhereNull('billing_interval_months')
                    ->orWhereNull('next_due_date');
            })->count();
    }

    /**
     * Return room options for the contract form without allowing a query-string
     * room ID to escape the current company/property scope.
     *
     * @return Collection<int, Room>
     */
    public function getCreateRoomOptions(
        bool $onboarding,
        ?int $tenantId = null,
        ?int $propertyId = null,
        ?int $roomId = null,
    ): Collection {
        $companyId = $this->companyContext->current()?->id ?? abort(403);

        if ($tenantId) {
            Tenant::query()->where('company_id', $companyId)->findOrFail($tenantId);
        }

        if ($propertyId) {
            Property::query()->where('company_id', $companyId)->findOrFail($propertyId);
        }

        if ($roomId) {
            $selectedRoom = Room::query()
                ->whereHas('property', fn ($query) => $query->where('company_id', $companyId))
                ->findOrFail($roomId);

            if ($propertyId && $selectedRoom->property_id !== $propertyId) {
                throw ValidationException::withMessages([
                    'room_id' => 'Kamar tidak sesuai dengan properti yang dipilih.',
                ]);
            }

            if ($onboarding) {
                $this->validateRoomAvailability($selectedRoom, $tenantId, true);
            }
        }

        return Room::query()
            ->whereHas('property', fn ($query) => $query->where('company_id', $companyId))
            ->when($propertyId, fn ($query) => $query->where('property_id', $propertyId))
            ->where('status', RoomStatus::Available->value)
            ->orderBy('code')
            ->get(['id', 'property_id', 'code', 'name', 'current_price']);
    }

    public function findById(int $id): RentalContract
    {
        return $this->query()->with([
            'tenant', 'property', 'room', 'reservation',
            'createdBy', 'approvedBy', 'contractExtensions',
            'checkIn', 'checkOut', 'bills', 'deposits'
        ])->findOrFail($id);
    }

    public function create(array $data): RentalContract
    {
        unset($data['lease_term_type']);
        $onboarding = (bool) ($data['onboarding'] ?? false);
        unset($data['onboarding']);
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        Tenant::where('company_id', $companyId)->findOrFail($data['tenant_id']);
        Property::where('company_id', $companyId)->findOrFail($data['property_id']);
        $room = Room::query()
            ->where('property_id', $data['property_id'])
            ->whereHas('property', fn ($query) => $query->where('company_id', $companyId))
            ->findOrFail($data['room_id']);
        $this->validateRoomAvailability($room, (int) $data['tenant_id'], $onboarding);
        $data['contract_number'] = $data['contract_number'] ?? 'CTR-' . strtoupper(\Illuminate\Support\Str::random(8));
        $data['status'] = $data['status'] ?? ContractStatus::Draft;
        $contract = RentalContract::create($data);
        $this->logScheduleChange($contract, [], $data);
        return $contract;
    }

    private function validateRoomAvailability(Room $room, ?int $tenantId, bool $onboarding): void
    {
        $activeContract = RentalContract::query()
            ->where('room_id', $room->id)
            ->whereIn('status', [ContractStatus::Active->value, ContractStatus::Expiring->value])
            ->first(['id', 'tenant_id']);

        if ($activeContract && (! $onboarding || ! $tenantId || $activeContract->tenant_id !== $tenantId)) {
            throw ValidationException::withMessages([
                'room_id' => 'Kamar ini sudah ditempati penghuni lain.',
            ]);
        }

        if ($room->status === RoomStatus::Available) {
            return;
        }

        throw ValidationException::withMessages([
            'room_id' => 'Kamar tidak tersedia untuk kontrak ini.',
        ]);
    }

    public function update(int $id, array $data): RentalContract
    {
        unset($data['lease_term_type']);
        return DB::transaction(function () use ($id, $data) {
            $contract = $this->query()->findOrFail($id);
            $old = $contract->only(['billing_anchor_date', 'billing_interval_months', 'next_due_date']);
            $contract->update($data);
            $fresh = $contract->fresh();
            $this->logScheduleChange($fresh, $old, $fresh->only(array_keys($old)));
            return $fresh;
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function getActiveList()
    {
        return $this->query()
            ->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring])
            ->with('tenant:id,name')
            ->orderBy('contract_number')
            ->get(['id', 'contract_number', 'tenant_id', 'end_date', 'rental_price']);
    }

    public function getCheckInCandidates()
    {
        return $this->query()->where('status', ContractStatus::Active)->whereDoesntHave('checkIn')
            ->with(['tenant:id,name', 'room:id,code,name'])->orderBy('contract_number')
            ->get(['id', 'contract_number', 'tenant_id', 'room_id']);
    }

    public function getCheckOutCandidates()
    {
        return $this->query()->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring])
            ->whereHas('checkIn')->whereDoesntHave('checkOut')
            ->with(['tenant:id,name', 'room:id,code,name'])->orderBy('contract_number')
            ->get(['id', 'contract_number', 'tenant_id', 'room_id']);
    }

    private function logScheduleChange(RentalContract $contract, array $old, array $new): void
    {
        $keys = ['billing_anchor_date', 'billing_interval_months', 'next_due_date'];
        $before = collect($old)->only($keys)->map(fn ($value) => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value)->all();
        $after = collect($new)->only($keys)->map(fn ($value) => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value)->all();
        if ($before === $after || ! collect($after)->filter(fn ($value) => $value !== null && $value !== '')->count()) {
            return;
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => empty($before) ? 'billing_schedule_set' : 'billing_schedule_updated',
            'module' => 'rental_contracts',
            'record_id' => $contract->id,
            'old_values' => $before ?: null,
            'new_values' => $after,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
