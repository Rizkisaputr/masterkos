<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaintenanceRequest\StoreMaintenanceRequestRequest;
use App\Http\Requests\MaintenanceRequest\UpdateMaintenanceRequestRequest;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MaintenanceRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceRequestController extends Controller
{
    public function __construct(private MaintenanceRequestService $maintenanceRequestService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'priority', 'property_id', 'sort_field', 'sort_direction']);
        return Inertia::render('MaintenanceRequests/Index', [
            'maintenanceRequests' => $this->maintenanceRequestService->getAll($filters),
            'filters' => $filters,
            'properties' => Property::select('id', 'name')->get(),
            'stats' => $this->maintenanceRequestService->getStats(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('MaintenanceRequests/Create', [
            'properties' => Property::select('id', 'name')->get(),
            'rooms' => Room::select('id', 'name')->get(),
            'tenants' => Tenant::select('id', 'name')->get(),
            'staff' => User::role(['admin', 'branch_manager', 'staff'])->select('id', 'name')->get(),
        ]);
    }

    public function store(StoreMaintenanceRequestRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;
        $this->maintenanceRequestService->create($data);
        return redirect()->route('maintenance-requests.index')->with('success', 'Permintaan perawatan berhasil dibuat.');
    }

    public function show(int $id): Response
    {
        return Inertia::render('MaintenanceRequests/Show', [
            'maintenanceRequest' => $this->maintenanceRequestService->findById($id),
        ]);
    }

    public function edit(int $id): Response
    {
        $maintenanceRequest = $this->maintenanceRequestService->findById($id);
        return Inertia::render('MaintenanceRequests/Edit', [
            'maintenanceRequest' => $maintenanceRequest,
            'properties' => Property::select('id', 'name')->get(),
            'rooms' => Room::select('id', 'name')->get(),
            'tenants' => Tenant::select('id', 'name')->get(),
            'staff' => User::role(['admin', 'branch_manager', 'staff'])->select('id', 'name')->get(),
        ]);
    }

    public function update(UpdateMaintenanceRequestRequest $request, int $id): RedirectResponse
    {
        $this->maintenanceRequestService->update($id, $request->validated());
        return redirect()->route('maintenance-requests.index')->with('success', 'Permintaan perawatan berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->maintenanceRequestService->delete($id);
        return redirect()->back()->with('success', 'Permintaan perawatan berhasil dihapus.');
    }
}
