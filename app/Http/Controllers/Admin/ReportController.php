<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BaseExport;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService)
    {
    }

    public function occupancy(Request $request): Response
    {
        $properties = Property::withCount(['rooms', 'rooms as occupied_count' => function ($q) {
            $q->where('status', 'occupied');
        }])->get();

        $summary = [
            'total_rooms' => Room::count(),
            'occupied' => Room::where('status', 'occupied')->count(),
            'available' => Room::where('status', 'available')->count(),
            'maintenance' => Room::where('status', 'maintenance')->count(),
            'occupancy_rate' => Room::count() > 0 ? round((Room::where('status', 'occupied')->count() / Room::count()) * 100, 1) : 0,
        ];

        return Inertia::render('Reports/Occupancy', [
            'properties' => $properties,
            'summary' => $summary,
        ]);
    }

    public function financial(Request $request): Response
    {
        $financials = $this->reportService->getMonthlyFinancials();

        return Inertia::render('Reports/Financial', [
            'monthlyIncome' => $financials['income'],
            'monthlyExpense' => $financials['expense'],
        ]);
    }

    public function tenants(Request $request): Response
    {
        return Inertia::render('Reports/Tenants', $this->reportService->getTenantReport());
    }

    public function maintenance(Request $request): Response
    {
        return Inertia::render('Reports/Maintenance', $this->reportService->getMaintenanceReport());
    }

    public function payments(Request $request): Response
    {
        return Inertia::render('Reports/Payments', $this->reportService->getPaymentReport());
    }

    public function profitLoss(Request $request): Response
    {
        $financials = $this->reportService->getMonthlyFinancials();

        return Inertia::render('Reports/ProfitLoss', [
            'rows' => $this->reportService->getFinancialExportRows(),
            'totalIncome' => collect($financials['income'])->sum('total'),
            'totalExpense' => collect($financials['expense'])->sum('total'),
        ]);
    }

    public function inventory(Request $request): Response
    {
        return Inertia::render('Reports/Inventory', $this->reportService->getInventoryReport());
    }

    public function exportExcel(Request $request)
    {
        $type = $request->query('type', 'occupancy');
        $data = [];
        $headings = [];

        switch ($type) {
            case 'occupancy':
                $headings = ['Properti', 'Total Kamar', 'Terisi', 'Tersedia', 'Rate (%)'];
                $properties = Property::withCount(['rooms', 'rooms as occupied_count' => fn($q) => $q->where('status', 'occupied')])->get();
                foreach ($properties as $p) {
                    $rate = $p->rooms_count > 0 ? round(($p->occupied_count / $p->rooms_count) * 100, 1) : 0;
                    $data[] = [$p->name, $p->rooms_count, $p->occupied_count, $p->rooms_count - $p->occupied_count, $rate];
                }
                break;
            case 'financial':
                $headings = ['Bulan', 'Pemasukan', 'Pengeluaran', 'Bersih'];
                $data = $this->reportService->getFinancialExportRows();
                break;
            case 'tenants':
                $headings = ['Nama', 'Telepon', 'Status', 'Total Kontrak', 'Total Tagihan'];
                $tenants = Tenant::withCount(['rentalContracts', 'bills'])->get();
                foreach ($tenants as $t) {
                    $data[] = [$t->name, $t->phone, $t->status, $t->rental_contracts_count, $t->bills_count];
                }
                break;
            default:
                $headings = ['Tidak ada data'];
                $data = [];
        }

        return Excel::download(new BaseExport($data, $headings), "laporan-{$type}-" . date('Y-m-d') . '.xlsx');
    }

    public function exportPdf(Request $request)
    {
        $type = $request->query('type', 'occupancy');
        $data = [];
        $title = '';

        switch ($type) {
            case 'occupancy':
                $title = 'Laporan Tingkat Hunian';
                $data['properties'] = Property::withCount(['rooms', 'rooms as occupied_count' => fn($q) => $q->where('status', 'occupied')])->get();
                $data['summary'] = [
                    'total' => Room::count(),
                    'occupied' => Room::where('status', 'occupied')->count(),
                    'available' => Room::where('status', 'available')->count(),
                ];
                break;
            case 'financial':
                $title = 'Laporan Keuangan';
                $data['financialRows'] = $this->reportService->getFinancialExportRows();
                break;
            default:
                $title = 'Laporan';
        }

        $data['title'] = $title;
        $data['date'] = date('d/m/Y');

        $pdf = App::make('dompdf.wrapper');
        $html = view('reports.blank', $data)->render();
        $pdf->loadHTML($html);

        return $pdf->download("laporan-{$type}-" . date('Y-m-d') . '.pdf');
    }
}
