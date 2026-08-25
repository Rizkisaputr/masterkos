<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentalContract\StoreRentalContractRequest;
use App\Http\Requests\RentalContract\UpdateRentalContractRequest;
use App\Services\RentalContractService;
use App\Services\PropertyService;
use App\Services\TenantService;
use App\Models\Room;
use App\Enums\RoomStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class RentalContractController extends Controller
{
    public function __construct(
        private RentalContractService $rentalContractService,
        private PropertyService $propertyService,
        private TenantService $tenantService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'property_id', 'room_id', 'billing_schedule']);
        $contracts = $this->rentalContractService->getAll($filters, $request->input('per_page', 15));
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('RentalContracts/Index', [
            'rentalContracts' => $contracts,
            'filters' => $filters,
            'properties' => $properties,
            'incompleteBillingScheduleCount' => $this->rentalContractService->incompleteBillingScheduleCount(),
        ]);
    }

    public function create(Request $request)
    {
        $properties = $this->propertyService->getActiveList();
        $tenants = $this->tenantService->getActiveList();

        return Inertia::render('RentalContracts/Create', [
            'properties' => $properties,
            'tenants' => $tenants,
            'rooms' => $this->rentalContractService->getCreateRoomOptions(
                $request->boolean('onboarding'),
                $request->integer('tenant_id') ?: null,
                $request->integer('property_id') ?: null,
                $request->integer('room_id') ?: null,
            ),
            'onboarding' => [
                'active' => $request->boolean('onboarding'),
                'tenant_id' => $request->integer('tenant_id') ?: null,
                'property_id' => $request->integer('property_id') ?: null,
                'room_id' => $request->integer('room_id') ?: null,
            ],
        ]);
    }

    public function store(StoreRentalContractRequest $request)
    {
        $contract = $this->rentalContractService->create([...$request->validated(), 'created_by' => auth()->id()]);

        if ($request->boolean('onboarding')) {
            return Redirect::to(route('tenants.show', $contract->tenant_id))->with('success', 'Current agreement dan jadwal pembayaran berhasil disimpan.');
        }

        return Redirect::to(route('rental-contracts.index'))->with('success', 'Data berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $contract = $this->rentalContractService->findById($id);

        return Inertia::render('RentalContracts/Show', ['contract' => $contract]);
    }

    public function edit(int $id)
    {
        $contract = $this->rentalContractService->findById($id);
        $properties = $this->propertyService->getActiveList();
        $tenants = $this->tenantService->getActiveList();

        return Inertia::render('RentalContracts/Edit', [
            'contract' => $contract,
            'properties' => $properties,
            'tenants' => $tenants,
            'rooms' => Room::query()
                ->where(function ($query) use ($contract) {
                    $query->whereIn('status', [RoomStatus::Available, RoomStatus::Reserved])
                        ->orWhere('id', $contract->room_id);
                })
                ->orderBy('code')
                ->get(['id', 'property_id', 'code', 'name', 'current_price']),
        ]);
    }

    public function update(UpdateRentalContractRequest $request, int $id)
    {
        $this->rentalContractService->update($id, $request->validated());

        return Redirect::to(route('rental-contracts.index'))->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->rentalContractService->delete($id);

        return Redirect::back()->with('success', 'Data berhasil dihapus.');
    }
}
