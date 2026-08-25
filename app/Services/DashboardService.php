<?php

namespace App\Services;

use App\Enums\CompanyMembershipStatus;
use App\Models\Bill;
use App\Models\CompanyUser;
use App\Models\Expense;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getStats(): array
    {
        $totalProperties = $this->propertyQuery()->count();
        $totalRooms = $this->roomQuery()->count();
        $occupiedRooms = $this->roomQuery()->where('status', 'occupied')->count();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();
        $monthlyIncome = $this->paymentQuery()->where('status', 'verified')->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount');
        $monthlyExpense = $this->expenseQuery()->whereBetween('expense_date', [$monthStart, $monthEnd])->sum('amount');

        return [
            'total_properties' => $totalProperties,
            'total_rooms' => $totalRooms,
            'occupied_rooms' => $occupiedRooms,
            'available_rooms' => $this->roomQuery()->where('status', 'available')->count(),
            'occupancy_rate' => $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0,
            'active_tenants' => $this->tenantQuery()->where('status', 'active')->count(),
            'active_contracts' => $this->contractQuery()->where('status', 'active')->count(),
            'monthly_income' => $monthlyIncome,
            'monthly_expense' => $monthlyExpense,
            'net_income' => $monthlyIncome - $monthlyExpense,
            'pending_bills' => $this->billQuery()->whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
            'overdue_bills' => $this->billQuery()->where('status', 'overdue')->count(),
            'pending_payments' => $this->paymentQuery()->where('status', 'pending')->count(),
            'open_maintenance' => $this->maintenanceQuery()->whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
            'total_users' => CompanyUser::query()->where('company_id', $this->companyId())->where('status', CompanyMembershipStatus::Active->value)->count(),
        ];
    }

    public function getMonthlyIncomeExpense(int $months = 6): array
    {
        $data = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $range = [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()];
            $data[] = [
                'month' => $date->translatedFormat('M Y'),
                'income' => (float) $this->paymentQuery()->where('status', 'verified')->whereBetween('payment_date', $range)->sum('amount'),
                'expense' => (float) $this->expenseQuery()->whereBetween('expense_date', $range)->sum('amount'),
            ];
        }

        return $data;
    }

    public function getRoomStatusDistribution(): array
    {
        return $this->roomQuery()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status')->toArray();
    }

    public function getMaintenanceByPriority(): array
    {
        return $this->maintenanceQuery()->select('priority', DB::raw('count(*) as total'))->groupBy('priority')->pluck('total', 'priority')->toArray();
    }

    public function getUpcomingContracts(int $days = 30)
    {
        return $this->contractQuery()->with(['tenant', 'property', 'room'])->where('status', 'active')
            ->whereDate('end_date', '<=', Carbon::now()->addDays($days))->orderBy('end_date')->limit(10)->get();
    }

    public function getRecentPayments(int $limit = 5)
    {
        return $this->paymentQuery()->with(['tenant', 'bill', 'paymentMethod'])->latest()->limit($limit)->get();
    }

    public function getTopProperties(): array
    {
        return $this->propertyQuery()->withCount(['rooms', 'activeContracts'])->limit(5)->get()->toArray();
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
    private function contractQuery(): Builder { return RentalContract::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function billQuery(): Builder { return Bill::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function paymentQuery(): Builder { return Payment::query()->whereHas('bill.property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function expenseQuery(): Builder { return Expense::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
    private function maintenanceQuery(): Builder { return MaintenanceRequest::query()->whereHas('property', fn (Builder $q) => $q->where('company_id', $this->companyId())); }
}
