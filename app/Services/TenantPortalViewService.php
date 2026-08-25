<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\DocumentType;
use App\Enums\TargetType;
use App\Models\Announcement;
use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantDocument;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class TenantPortalViewService
{
    public function __construct(private readonly TenantPortalContext $context) {}

    public function dashboard(): array
    {
        $tenant = $this->tenant();
        $contract = $this->currentContract();
        $nextBill = $tenant->bills()->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->where('remaining_amount', '>', 0)->orderBy('due_date')->first();
        $lastPayment = $tenant->payments()->with(['paymentMethod:id,name', 'bill:id,bill_number'])
            ->where('status', 'verified')->latest('payment_date')->first()?->makeHidden(['proof_image']);

        return [
            'tenant' => $tenant->only(['id', 'name', 'tenant_number']),
            'contract' => $contract,
            'room' => $contract?->room,
            'nextBill' => $nextBill,
            'billPreview' => ! $nextBill && $contract?->next_due_date ? [
                'amount' => $contract->rental_price,
                'due_date' => $contract->next_due_date,
                'unissued' => true,
            ] : null,
            'lastPayment' => $lastPayment,
            'announcements' => $this->announcementQuery()->latest('published_at')->limit(3)->get(),
            'unreadNotificationCount' => $this->notificationQuery()->whereNull('read_at')->count(),
        ];
    }

    public function profile(): array
    {
        $tenant = $this->tenant();
        $identity = (string) $tenant->identity_number;

        return [
            ...$tenant->only([
                'id', 'name', 'email', 'phone', 'status',
                'historical_move_in_date', 'historical_move_in_date_precision',
            ]),
            'masked_identity_number' => $identity
                ? mb_substr($identity, 0, 4).'••••••••'.mb_substr($identity, -4)
                : null,
        ];
    }

    public function room(): ?RentalContract
    {
        return $this->currentContract();
    }

    public function contracts(): LengthAwarePaginator
    {
        return $this->tenant()->rentalContracts()->with(['property:id,name', 'room:id,room_number,name'])
            ->latest('start_date')->paginate(15)->through(fn (RentalContract $contract) => $this->sanitizeContract($contract));
    }

    public function contract(int $id): RentalContract
    {
        $contract = $this->tenant()->rentalContracts()->with(['property:id,name,address', 'room:id,room_number,name'])
            ->whereKey($id)->firstOrFail();

        return $this->sanitizeContract($contract);
    }

    public function bills(?string $status): LengthAwarePaginator
    {
        $allowed = ['unpaid', 'partial', 'paid', 'overdue'];

        return $this->tenant()->bills()
            ->when(in_array($status, $allowed, true), fn ($query) => $query->where('status', $status))
            ->latest('due_date')->paginate(15)->withQueryString();
    }

    public function bill(int $id): Bill
    {
        $bill = $this->tenant()->bills()->with([
            'billItems.billCategory:id,name',
            'payments' => fn ($query) => $query->with('paymentMethod:id,name')->latest('payment_date'),
        ])->whereKey($id)->firstOrFail();
        $bill->payments->each->makeHidden(['proof_image']);

        return $bill;
    }

    public function payments(): LengthAwarePaginator
    {
        return $this->tenant()->payments()->with(['paymentMethod:id,name', 'bill:id,bill_number'])
            ->latest('payment_date')->paginate(15)->through(fn (Payment $payment) => $payment->makeHidden(['proof_image']));
    }

    public function payment(int $id): Payment
    {
        return $this->tenant()->payments()->with(['paymentMethod:id,name', 'bill:id,bill_number,due_date,total_amount'])
            ->whereKey($id)->firstOrFail()->makeHidden(['proof_image']);
    }

    public function announcements(): LengthAwarePaginator
    {
        return $this->announcementQuery()->latest('published_at')->paginate(15);
    }

    public function announcement(int $id): Announcement
    {
        return $this->announcementQuery()->whereKey($id)->firstOrFail();
    }

    public function maintenanceRequests(): LengthAwarePaginator
    {
        return $this->tenant()->maintenanceRequests()->with(['property:id,name', 'room:id,room_number,name'])
            ->latest('reported_at')->paginate(15);
    }

    public function maintenanceRequest(int $id): MaintenanceRequest
    {
        return $this->tenant()->maintenanceRequests()->with([
            'property:id,name', 'room:id,room_number,name', 'maintenanceAttachments:id,maintenance_request_id,file_type,caption',
        ])->whereKey($id)->firstOrFail();
    }

    public function documents(): LengthAwarePaginator
    {
        return $this->tenant()->tenantDocuments()->latest()->paginate(15)->through(function (TenantDocument $document) {
            $type = DocumentType::tryFrom((string) $document->document_type);
            $document->setAttribute('type_label', $type?->label() ?? 'Dokumen');
            $document->setAttribute('has_file', filled($document->file_path));
            $document->makeHidden('file_path');

            return $document;
        });
    }

    public function document(int $id): TenantDocument
    {
        return $this->tenant()->tenantDocuments()->whereKey($id)->firstOrFail();
    }

    public function notifications(): LengthAwarePaginator
    {
        return $this->notificationQuery()->latest()->paginate(20);
    }

    public function notification(string $id)
    {
        return $this->notificationQuery()->whereKey($id)->firstOrFail();
    }

    public function markAllNotificationsAsRead(): void
    {
        $this->notificationQuery()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function currentContract(): ?RentalContract
    {
        $contract = $this->tenant()->rentalContracts()->with([
            'property:id,name,address',
            'room:id,property_id,building_id,floor_id,room_type_id,room_number,name,size,current_price',
            'room.building:id,name', 'room.floor:id,name,floor_number',
            'room.roomType:id,name,bathroom_type', 'room.roomType.facilities:id,name',
            'room.roomFacilities.facility:id,name',
        ])->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring])
            ->latest('start_date')->first();

        return $contract ? $this->sanitizeContract($contract) : null;
    }

    private function announcementQuery(): Builder
    {
        $tenant = $this->tenant();
        $contract = $this->currentContract();
        $timezone = $this->context->currentCompany()?->timezone ?? 'Asia/Jakarta';
        $now = Carbon::now($timezone);

        return Announcement::query()->where('company_id', $tenant->company_id)
            ->where('is_active', true)
            ->whereNotNull('published_at')->where('published_at', '<=', $now)
            ->where(fn ($query) => $query->whereNull('expired_at')->orWhere('expired_at', '>=', $now))
            ->where(function ($query) use ($tenant, $contract): void {
                $query->where('target_type', TargetType::All->value)
                    ->orWhere(fn ($target) => $target->where('target_type', TargetType::Tenant->value)->where('tenant_id', $tenant->id));

                if ($contract) {
                    $query->orWhere(fn ($target) => $target->where('target_type', TargetType::Property->value)->where('property_id', $contract->property_id))
                        ->orWhere(fn ($target) => $target->where('target_type', TargetType::Building->value)->where('building_id', $contract->room?->building_id))
                        ->orWhere(fn ($target) => $target->where('target_type', TargetType::Floor->value)->where('floor_id', $contract->room?->floor_id))
                        ->orWhere(fn ($target) => $target->where('target_type', TargetType::Room->value)->where('room_id', $contract->room_id));
                }
            });
    }

    private function notificationQuery()
    {
        $tenant = $this->tenant();

        return $tenant->user->notifications()
            ->where('data->company_id', $tenant->company_id)
            ->where('data->tenant_id', $tenant->id);
    }

    private function tenant(): Tenant
    {
        return $this->context->currentTenant() ?? abort(403);
    }

    private function sanitizeContract(RentalContract $contract): RentalContract
    {
        $contract->setAttribute('has_contract_file', filled($contract->contract_file));

        return $contract->makeHidden([
            'contract_file', 'deposit_amount', 'created_by', 'approved_by', 'notes',
        ]);
    }
}
