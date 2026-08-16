<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomTransfer\StoreRoomTransferRequest;
use App\Http\Requests\RoomTransfer\UpdateRoomTransferRequest;
use App\Services\RoomTransferService;
use App\Services\RentalContractService;
use App\Services\RoomService;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class RoomTransferController extends Controller
{
    public function __construct(
        private RoomTransferService $roomTransferService,
        private RentalContractService $rentalContractService,
        private RoomService $roomService,
        private TenantService $tenantService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'rental_contract_id']);
        $transfers = $this->roomTransferService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('RoomTransfers/Index', [
            'transfers' => $transfers,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        $contracts = $this->rentalContractService->getActiveList();
        $rooms = $this->roomService->getActiveList();
        $tenants = $this->tenantService->getActiveList();

        return Inertia::render('RoomTransfers/Create', [
            'contracts' => $contracts,
            'rooms' => $rooms,
            'tenants' => $tenants,
        ]);
    }

    public function store(StoreRoomTransferRequest $request)
    {
        $this->roomTransferService->create([...$request->validated(), 'created_by' => auth()->id()]);

        return Redirect::to(route('room-transfers.index'))->with('success', 'Transfer kamar berhasil diajukan.');
    }

    public function show(int $id)
    {
        $transfer = $this->roomTransferService->findById($id);

        return Inertia::render('RoomTransfers/Show', ['transfer' => $transfer]);
    }

    public function edit(int $id)
    {
        $transfer = $this->roomTransferService->findById($id);
        $contracts = $this->rentalContractService->getActiveList();
        $tenants = $this->tenantService->getActiveList();
        $rooms = $this->roomService->getActiveList();

        return Inertia::render('RoomTransfers/Edit', [
            'transfer' => $transfer,
            'contracts' => $contracts,
            'tenants' => $tenants,
            'rooms' => $rooms,
        ]);
    }

    public function update(UpdateRoomTransferRequest $request, int $id)
    {
        $this->roomTransferService->update($id, $request->validated());

        return Redirect::to(route('room-transfers.index'))->with('success', 'Transfer kamar berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->roomTransferService->delete($id);

        return Redirect::back()->with('success', 'Transfer kamar berhasil dihapus.');
    }

    public function approve(int $id)
    {
        $this->roomTransferService->approve($id);

        return Redirect::back()->with('success', 'Transfer kamar berhasil disetujui.');
    }

    public function cancel(int $id)
    {
        $this->roomTransferService->cancel($id);

        return Redirect::back()->with('success', 'Transfer kamar berhasil dibatalkan.');
    }
}
