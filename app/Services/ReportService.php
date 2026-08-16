<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Tenant;
use Carbon\Carbon;

class ReportService
{
    public function getTenantReport(): array
    {
        return [
            'tenants' => Tenant::withCount(['rentalContracts', 'bills', 'payments'])
                ->latest()->paginate(15),
            'summary' => [
                'total' => Tenant::count(),
                'active' => Tenant::where('status', 'active')->count(),
                'incoming' => Tenant::where('status', 'incoming')->count(),
                'will_leave' => Tenant::where('status', 'will_leave')->count(),
            ],
        ];
    }

    public function getMaintenanceReport(): array
    {
        return [
            'requests' => MaintenanceRequest::with(['property:id,name', 'room:id,room_number', 'assignedTo:id,name'])
                ->latest()->paginate(15),
            'summary' => [
                'total' => MaintenanceRequest::count(),
                'completed' => MaintenanceRequest::where('status', 'completed')->count(),
                'open' => MaintenanceRequest::whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
                'total_cost' => (float) MaintenanceRequest::sum('actual_cost'),
            ],
        ];
    }

    public function getPaymentReport(): array
    {
        return [
            'payments' => Payment::with(['tenant:id,name', 'paymentMethod:id,name'])->latest('payment_date')->paginate(15),
            'summary' => [
                'total' => Payment::count(),
                'verified' => Payment::where('status', 'verified')->count(),
                'pending' => Payment::where('status', 'pending')->count(),
                'verified_amount' => (float) Payment::where('status', 'verified')->sum('amount'),
            ],
        ];
    }

    public function getInventoryReport(): array
    {
        return [
            'inventories' => Inventory::with(['property:id,name', 'room:id,room_number'])->latest()->paginate(15),
            'summary' => [
                'items' => Inventory::count(),
                'quantity' => (int) Inventory::sum('quantity'),
                'value' => (float) Inventory::selectRaw('COALESCE(SUM(quantity * purchase_price), 0) AS total')->value('total'),
                'damaged' => Inventory::whereIn('condition', ['minor_damage', 'major_damage'])->sum('quantity'),
            ],
        ];
    }

    public function getMonthlyFinancials(int $months = 12): array
    {
        $income = [];
        $expense = [];

        for ($offset = $months - 1; $offset >= 0; $offset--) {
            $date = now()->subMonths($offset);
            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();

            $income[] = $this->monthlyRow(
                $date,
                Payment::query()
                    ->where('status', 'verified')
                    ->whereBetween('payment_date', [$start, $end])
                    ->sum('amount')
            );

            $expense[] = $this->monthlyRow(
                $date,
                Expense::query()
                    ->whereBetween('expense_date', [$start, $end])
                    ->sum('amount')
            );
        }

        return [
            'income' => $income,
            'expense' => $expense,
        ];
    }

    public function getFinancialExportRows(int $months = 12): array
    {
        $financials = $this->getMonthlyFinancials($months);

        return collect($financials['income'])
            ->zip($financials['expense'])
            ->map(function ($rows) {
                [$income, $expense] = $rows;

                return [
                    sprintf('%s-%s', $income['year'], $income['month']),
                    $income['total'],
                    $expense['total'],
                    $income['total'] - $expense['total'],
                ];
            })
            ->values()
            ->all();
    }

    private function monthlyRow(Carbon $date, mixed $total): array
    {
        return [
            'year' => $date->format('Y'),
            'month' => $date->format('m'),
            'total' => (float) $total,
        ];
    }
}
