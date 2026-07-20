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
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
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
        $monthlyIncome = Payment::where('status', 'verified')
            ->selectRaw("strftime('%Y', payment_date) as year, strftime('%m', payment_date) as month, SUM(amount) as total")
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get();

        $monthlyExpense = Expense::selectRaw("strftime('%Y', expense_date) as year, strftime('%m', expense_date) as month, SUM(amount) as total")
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get();

        return Inertia::render('Reports/Financial', [
            'monthlyIncome' => $monthlyIncome,
            'monthlyExpense' => $monthlyExpense,
        ]);
    }

    public function tenants(Request $request): Response
    {
        $tenants = Tenant::withCount(['rentalContracts', 'bills', 'payments'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return Inertia::render('Reports/Tenants', [
            'tenants' => $tenants,
        ]);
    }

    public function maintenance(Request $request): Response
    {
        $requests = MaintenanceRequest::with(['property', 'room', 'assignedTo'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $stats = [
            'total' => MaintenanceRequest::count(),
            'completed' => MaintenanceRequest::where('status', 'completed')->count(),
            'open' => MaintenanceRequest::whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
            'total_cost' => MaintenanceRequest::sum('actual_cost'),
        ];

        return Inertia::render('Reports/Maintenance', [
            'requests' => $requests,
            'stats' => $stats,
        ]);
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
                $income = Payment::where('status', 'verified')->selectRaw("strftime('%Y-%m', payment_date) as period, SUM(amount) as total")->groupBy('period')->pluck('total', 'period');
                $expense = Expense::selectRaw("strftime('%Y-%m', expense_date) as period, SUM(amount) as total")->groupBy('period')->pluck('total', 'period');
                $periods = array_unique(array_merge($income->keys()->toArray(), $expense->keys()->toArray()));
                sort($periods);
                foreach ($periods as $period) {
                    $inc = (float)($income[$period] ?? 0);
                    $exp = (float)($expense[$period] ?? 0);
                    $data[] = [$period, $inc, $exp, $inc - $exp];
                }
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
                $income = Payment::where('status', 'verified')->selectRaw("strftime('%Y-%m', payment_date) as period, SUM(amount) as total")->groupBy('period')->pluck('total', 'period');
                $expense = Expense::selectRaw("strftime('%Y-%m', expense_date) as period, SUM(amount) as total")->groupBy('period')->pluck('total', 'period');
                $data['income'] = $income;
                $data['expense'] = $expense;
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
