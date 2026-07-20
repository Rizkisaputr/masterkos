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
        $tenants = $this->tenantService->getActiveList();

        return Inertia::render('CheckIns/Create', ['tenants' => $tenants]);
    }

    public function store(StoreCheckInRequest $request)
    {
        $this->checkInService->create($request->validated());

        return Redirect::to(route('check-ins.index'))->with('success', 'Check-in berhasil dicatat.');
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

        return Redirect::to(route('check-ins.index'))->with('success', 'Check-in berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->checkInService->delete($id);

        return Redirect::back()->with('success', 'Check-in berhasil dihapus.');
    }
}
