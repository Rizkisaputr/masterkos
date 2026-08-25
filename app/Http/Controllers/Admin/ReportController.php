<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BaseExport;
use App\Services\ReportService;
use App\Services\EffectiveFeatureService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly EffectiveFeatureService $effectiveFeatures,
    )
    {
    }

    public function occupancy(Request $request): Response
    {
        return Inertia::render('Reports/Occupancy', $this->reportService->getOccupancyReport($request->integer('property_id') ?: null));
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
        $this->authorizeExportType($type);
        $data = [];
        $headings = [];

        switch ($type) {
            case 'occupancy':
                $headings = ['Properti', 'Total Kamar', 'Terisi', 'Tersedia', 'Rate (%)'];
                $data = $this->reportService->getOccupancyExportRows();
                break;
            case 'financial':
                $headings = ['Bulan', 'Pemasukan', 'Pengeluaran', 'Bersih'];
                $data = $this->reportService->getFinancialExportRows();
                break;
            case 'tenants':
                $headings = ['Nama', 'Telepon', 'Status', 'Total Kontrak', 'Total Tagihan'];
                $data = $this->reportService->getTenantExportRows();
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
        $this->authorizeExportType($type);
        $data = [];
        $title = '';

        switch ($type) {
            case 'occupancy':
                $title = 'Laporan Tingkat Hunian';
                $occupancy = $this->reportService->getOccupancyReport();
                $data['properties'] = $occupancy['properties'];
                $data['summary'] = [
                    'total' => $occupancy['summary']['total_rooms'],
                    'occupied' => $occupancy['summary']['occupied'],
                    'available' => $occupancy['summary']['available'],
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

    private function authorizeExportType(string $type): void
    {
        $feature = [
            'occupancy' => 'occupancy_reports',
            'financial' => 'financial_reports',
            'tenants' => 'tenant_reports',
        ][$type] ?? null;

        abort_unless($feature && $this->effectiveFeatures->hasFeature($feature), 403, 'Jenis laporan tidak tersedia untuk perusahaan ini.');
    }
}
