<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function index(Request $request): Response
    {
        $stats = $this->dashboardService->getStats();
        $monthlyData = $this->dashboardService->getMonthlyIncomeExpense();
        $roomDistribution = $this->dashboardService->getRoomStatusDistribution();
        $maintenanceByPriority = $this->dashboardService->getMaintenanceByPriority();
        $upcomingContracts = $this->dashboardService->getUpcomingContracts();
        $recentPayments = $this->dashboardService->getRecentPayments();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'monthlyData' => $monthlyData,
            'roomDistribution' => $roomDistribution,
            'maintenanceByPriority' => $maintenanceByPriority,
            'upcomingContracts' => $upcomingContracts,
            'recentPayments' => $recentPayments,
        ]);
    }
}
