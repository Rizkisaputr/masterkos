<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getStats(): array
    {
        $totalProperties = Property::count();
        $totalRooms = Room::count();
        $occupiedRooms = Room::where('status', 'occupied')->count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $totalContracts = RentalContract::where('status', 'active')->count();
        $availableRooms = Room::where('status', 'available')->count();

        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

        // Financial summary (current month)
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $monthlyIncome = Payment::where('status', 'verified')
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->sum('amount') ?? 0;

        $monthlyExpense = Expense::whereBetween('expense_date', [$monthStart, $monthEnd])
            ->sum('amount') ?? 0;

        $pendingBills = Bill::whereIn('status', ['unpaid', 'partial', 'overdue'])->count();
        $overdueBills = Bill::where('status', 'overdue')->count();
        $pendingPayments = Payment::where('status', 'pending')->count();
        $openMaintenance = MaintenanceRequest::whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count();
        $totalUsers = User::count();

        return [
            'total_properties' => $totalProperties,
            'total_rooms' => $totalRooms,
            'occupied_rooms' => $occupiedRooms,
            'available_rooms' => $availableRooms,
            'occupancy_rate' => $occupancyRate,
            'active_tenants' => $activeTenants,
            'active_contracts' => $totalContracts,
            'monthly_income' => $monthlyIncome,
            'monthly_expense' => $monthlyExpense,
            'net_income' => $monthlyIncome - $monthlyExpense,
            'pending_bills' => $pendingBills,
            'overdue_bills' => $overdueBills,
            'pending_payments' => $pendingPayments,
            'open_maintenance' => $openMaintenance,
            'total_users' => $totalUsers,
        ];
    }

    public function getMonthlyIncomeExpense(int $months = 6): array
    {
        $data = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthStart = $date->copy()->startOfMonth();
            $monthEnd = $date->copy()->endOfMonth();

            $income = Payment::where('status', 'verified')
                ->whereBetween('payment_date', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0;

            $expense = Expense::whereBetween('expense_date', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0;

            $data[] = [
                'month' => $date->translatedFormat('M Y'),
                'income' => (float) $income,
                'expense' => (float) $expense,
            ];
        }
        return $data;
    }

    public function getRoomStatusDistribution(): array
    {
        return Room::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
    }

    public function getMaintenanceByPriority(): array
    {
        return MaintenanceRequest::select('priority', DB::raw('count(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->toArray();
    }

    public function getUpcomingContracts(int $days = 30)
    {
        $endDate = Carbon::now()->addDays($days);
        return RentalContract::with(['tenant', 'property', 'room'])
            ->where('status', 'active')
            ->whereDate('end_date', '<=', $endDate)
            ->orderBy('end_date')
            ->limit(10)
            ->get();
    }

    public function getRecentPayments(int $limit = 5)
    {
        return Payment::with(['tenant', 'bill', 'paymentMethod'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function getTopProperties(): array
    {
        return Property::withCount(['rooms', 'activeContracts'])
            ->limit(5)
            ->get()
            ->toArray();
    }
}
