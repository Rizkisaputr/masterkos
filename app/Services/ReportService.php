<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getOccupancyReport(?int $propertyId = null): array
    {
        $properties = $this->propertyQuery()->when($propertyId, fn (Builder $query) => $query->whereKey($propertyId))->withCount([
            'rooms',
            'rooms as occupied_count' => fn (Builder $query) => $query->where('status', 'occupied'),
        ])->get();
        $total = $this->roomQuery()->when($propertyId, fn (Builder $query) => $query->where('property_id', $propertyId))->count();
        $occupied = $this->roomQuery()->when($propertyId, fn (Builder $query) => $query->where('property_id', $propertyId))->where('status', 'occupied')->count();

        return [
            'properties' => $properties,
            'summary' => [
                'total_rooms' => $total,
                'occupied' => $occupied,
                'available' => $this->roomQuery()->when($propertyId, fn (Builder $query) => $query->where('property_id', $propertyId))->where('status', 'available')->count(),
                'maintenance' => $this->roomQuery()->when($propertyId, fn (Builder $query) => $query->where('property_id', $propertyId))->where('status', 'maintenance')->count(),
                'occupancy_rate' => $total > 0 ? round(($occupied / $total) * 100, 1) : 0,
            ],
        ];
    }

    public function getTenantReport(): array
    {
        return [
            'tenants' => $this->tenantQuery()->withCount(['rentalContracts', 'bills', 'payments'])->latest()->paginate(15),
            'summary' => [
                'total' => $this->tenantQuery()->count(),
                'active' => $this->tenantQuery()->where('status', 'active')->count(),
                'incoming' => $this->tenantQuery()->where('status', 'incoming')->count(),
                'will_leave' => $this->tenantQuery()->where('status', 'will_leave')->count(),
            ],
        ];
    }

    public function getMaintenanceReport(): array
    {
        return [
            'requests' => $this->maintenanceQuery()->with(['property:id,name', 'room:id,room_number', 'assignedTo:id,name'])->latest()->paginate(15),
            'summary' => [
                'total' => $this->maintenanceQuery()->count(),
                'completed' => $this->maintenanceQuery()->where('status', 'completed')->count(),
                'open' => $this->maintenanceQuery()->whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
                'total_cost' => (float) $this->maintenanceQuery()->sum('actual_cost'),
            ],
        ];
    }

    public function getPaymentReport(): array
    {
        return [
            'payments' => $this->paymentQuery()->with(['tenant:id,name', 'paymentMethod:id,name'])->latest('payment_date')->paginate(15),
            'summary' => [
                'total' => $this->paymentQuery()->count(),
                'verified' => $this->paymentQuery()->where('status', 'verified')->count(),
                'pending' => $this->paymentQuery()->where('status', 'pending')->count(),
                'verified_amount' => (float) $this->paymentQuery()->where('status', 'verified')->sum('amount'),
            ],
        ];
    }

    public function getInventoryReport(): array
    {
        return [
            'inventories' => $this->inventoryQuery()->with(['property:id,name', 'room:id,room_number'])->latest()->paginate(15),
            'summary' => [
                'items' => $this->inventoryQuery()->count(),
                'quantity' => (int) $this->inventoryQuery()->sum('quantity'),
                'value' => (float) $this->inventoryQuery()->selectRaw('COALESCE(SUM(quantity * purchase_price), 0) AS total')->value('total'),
                'damaged' => $this->inventoryQuery()->whereIn('condition', ['minor_damage', 'major_damage'])->sum('quantity'),
            ],
        ];
    }

    public function getMonthlyFinancials(int $months = 12): array
    {
        $income = [];
        $expense = [];
        for ($offset = $months - 1; $offset >= 0; $offset--) {
            $date = now()->subMonths($offset);
            $range = [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()];
            $income[] = $this->monthlyRow($date, $this->paymentQuery()->where('status', 'verified')->whereBetween('payment_date', $range)->sum('amount'));
            $expense[] = $this->monthlyRow($date, $this->expenseQuery()->whereBetween('expense_date', $range)->sum('amount'));
        }

        return ['income' => $income, 'expense' => $expense];
    }

    public function getOccupancyExportRows(): array
    {
        return $this->getOccupancyReport()['properties']->map(function (Property $property) {
            $rate = $property->rooms_count > 0 ? round(($property->occupied_count / $property->rooms_count) * 100, 1) : 0;
            return [$property->name, $property->rooms_count, $property->occupied_count, $property->rooms_count - $property->occupied_count, $rate];
        })->all();
    }

    public function getTenantExportRows(): array
    {
        return $this->tenantQuery()->withCount(['rentalContracts', 'bills'])->get()->map(fn (Tenant $tenant) => [
            $tenant->name, $tenant->phone, $tenant->status, $tenant->rental_contracts_count, $tenant->bills_count,
        ])->all();
    }

    public function getFinancialExportRows(int $months = 12): array
    {
        $financials = $this->getMonthlyFinancials($months);
        return collect($financials['income'])->zip($financials['expense'])->map(function ($rows) {
            [$income, $expense] = $rows;
            return [sprintf('%s-%s', $income['year'], $income['month']), $income['total'], $expense['total'], $income['total'] - $expense['total']];
        })->values()->all();
    }

    private function monthlyRow(Carbon $date, mixed $total): array
    {
        return ['year' => $date->format('Y'), 'month' => $date->format('m'), 'total' => (float) $total];
    }

    private function companyId(): int
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Pilih perusahaan aktif terlebih dahulu.');
        return (int) $company->getKey();
    }

    private function propertyQuery(): Builder { return Property::query()->where('company_id', $this->companyId()); }
    private function roomQuery(): Builder { return Room::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function tenantQuery(): Builder { return Tenant::query()->where('company_id', $this->companyId()); }
    private function paymentQuery(): Builder { return Payment::query()->whereHas('bill.property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function expenseQuery(): Builder { return Expense::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function maintenanceQuery(): Builder { return MaintenanceRequest::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function inventoryQuery(): Builder { return Inventory::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
}
