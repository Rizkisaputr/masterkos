<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckOut\StoreCheckOutRequest;
use App\Http\Requests\CheckOut\UpdateCheckOutRequest;
use App\Services\CheckOutService;
use App\Services\TenantService;
use App\Services\RoomService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;
use App\Models\RentalContract;
use App\Enums\ContractStatus;

class CheckOutController extends Controller
{
    public function __construct(
        private CheckOutService $checkOutService,
        private TenantService $tenantService,
        private RoomService $roomService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search']);
        $checkOuts = $this->checkOutService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('CheckOuts/Index', [
            'checkOuts' => $checkOuts,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        $contracts = RentalContract::query()
            ->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring])
            ->whereHas('checkIn')
            ->whereDoesntHave('checkOut')
            ->with(['tenant:id,name', 'room:id,code,name'])
            ->orderBy('contract_number')
            ->get(['id', 'contract_number', 'tenant_id', 'room_id']);

        return Inertia::render('CheckOuts/Create', ['contracts' => $contracts]);
    }

    public function store(StoreCheckOutRequest $request)
    {
        $this->checkOutService->create([...$request->validated(), 'handled_by' => $request->user()->id]);

        return Redirect::to(route('check-outs.index'))->with('success', 'Data berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $checkOut = $this->checkOutService->findById($id);

        return Inertia::render('CheckOuts/Show', ['checkOut' => $checkOut]);
    }

    public function edit(int $id)
    {
        $checkOut = $this->checkOutService->findById($id);
        $tenants = $this->tenantService->getActiveList();

        return Inertia::render('CheckOuts/Edit', [
            'checkOut' => $checkOut,
            'tenants' => $tenants,
        ]);
    }

    public function update(UpdateCheckOutRequest $request, int $id)
    {
        $this->checkOutService->update($id, $request->validated());

        return Redirect::to(route('check-outs.index'))->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->checkOutService->delete($id);

        return Redirect::back()->with('success', 'Data berhasil dihapus.');
    }
}
