<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bill\StoreBillRequest;
use App\Http\Requests\Bill\UpdateBillRequest;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\Property;
use App\Models\Room;
use App\Services\BillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    public function __construct(private BillService $billService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'sort_field', 'sort_direction']);
        return Inertia::render('Bills/Index', [
            'bills' => $this->billService->getAll($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Bills/Create', [
            'tenants' => Tenant::select('id', 'name')->get(),
            'properties' => Property::select('id', 'name')->get(),
            'rooms' => Room::select('id', 'name')->get(),
            'contracts' => RentalContract::select('id', 'contract_number')->get(),
        ]);
    }

    public function store(StoreBillRequest $request): RedirectResponse
    {
        $this->billService->create([...$request->validated(), 'created_by' => auth()->id()]);
        return redirect()->route('bills.index')->with('success', 'Tagihan berhasil dibuat.');
    }

    public function show(int $id): Response
    {
        return Inertia::render('Bills/Show', [
            'bill' => $this->billService->findById($id),
        ]);
    }

    public function edit(int $id): Response
    {
        $bill = $this->billService->findById($id);
        return Inertia::render('Bills/Edit', [
            'bill' => $bill,
            'tenants' => Tenant::select('id', 'name')->get(),
            'properties' => Property::select('id', 'name')->get(),
            'rooms' => Room::select('id', 'name')->get(),
            'contracts' => RentalContract::select('id', 'contract_number')->get(),
        ]);
    }

    public function update(UpdateBillRequest $request, int $id): RedirectResponse
    {
        $this->billService->update($id, $request->validated());
        return redirect()->route('bills.index')->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->billService->delete($id);
        return redirect()->back()->with('success', 'Tagihan berhasil dihapus.');
    }
}
