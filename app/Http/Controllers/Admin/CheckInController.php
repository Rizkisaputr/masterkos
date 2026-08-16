<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIn\StoreCheckInRequest;
use App\Http\Requests\CheckIn\UpdateCheckInRequest;
use App\Services\CheckInService;
use App\Services\TenantService;
use App\Services\RoomService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;
use App\Models\RentalContract;
use App\Enums\ContractStatus;

class CheckInController extends Controller
{
    public function __construct(
        private CheckInService $checkInService,
        private TenantService $tenantService,
        private RoomService $roomService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search']);
        $checkIns = $this->checkInService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('CheckIns/Index', [
            'checkIns' => $checkIns,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        $contracts = RentalContract::query()
            ->where('status', ContractStatus::Active)
            ->whereDoesntHave('checkIn')
            ->with(['tenant:id,name', 'room:id,code,name'])
            ->orderBy('contract_number')
            ->get(['id', 'contract_number', 'tenant_id', 'room_id']);

        return Inertia::render('CheckIns/Create', ['contracts' => $contracts]);
    }

    public function store(StoreCheckInRequest $request)
    {
        $this->checkInService->create([...$request->validated(), 'handled_by' => $request->user()->id]);

        return Redirect::to(route('check-ins.index'))->with('success', 'Data berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $checkIn = $this->checkInService->findById($id);

        return Inertia::render('CheckIns/Show', ['checkIn' => $checkIn]);
    }

    public function edit(int $id)
    {
        $checkIn = $this->checkInService->findById($id);
        $tenants = $this->tenantService->getActiveList();

        return Inertia::render('CheckIns/Edit', [
            'checkIn' => $checkIn,
            'tenants' => $tenants,
        ]);
    }

    public function update(UpdateCheckInRequest $request, int $id)
    {
        $this->checkInService->update($id, $request->validated());

        return Redirect::to(route('check-ins.index'))->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->checkInService->delete($id);

        return Redirect::back()->with('success', 'Data berhasil dihapus.');
    }
}
