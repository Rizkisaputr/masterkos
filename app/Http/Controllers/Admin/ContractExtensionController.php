<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContractExtension\StoreContractExtensionRequest;
use App\Http\Requests\ContractExtension\UpdateContractExtensionRequest;
use App\Services\ContractExtensionService;
use App\Services\RentalContractService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class ContractExtensionController extends Controller
{
    public function __construct(
        private ContractExtensionService $contractExtensionService,
        private RentalContractService $rentalContractService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'rental_contract_id']);
        $extensions = $this->contractExtensionService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('ContractExtensions/Index', [
            'extensions' => $extensions,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        $contracts = $this->rentalContractService->getActiveList();

        return Inertia::render('ContractExtensions/Create', ['contracts' => $contracts]);
    }

    public function store(StoreContractExtensionRequest $request)
    {
        $this->contractExtensionService->create([...$request->validated(), 'created_by' => auth()->id()]);

        return Redirect::to(route('contract-extensions.index'))->with('success', 'Perpanjangan sewa berhasil diajukan.');
    }

    public function show(int $id)
    {
        $extension = $this->contractExtensionService->findById($id);

        return Inertia::render('ContractExtensions/Show', ['extension' => $extension]);
    }

    public function edit(int $id)
    {
        $extension = $this->contractExtensionService->findById($id);
        $contracts = $this->rentalContractService->getActiveList();

        return Inertia::render('ContractExtensions/Edit', [
            'extension' => $extension,
            'contracts' => $contracts,
        ]);
    }

    public function update(UpdateContractExtensionRequest $request, int $id)
    {
        $this->contractExtensionService->update($id, $request->validated());

        return Redirect::to(route('contract-extensions.index'))->with('success', 'Perpanjangan sewa berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->contractExtensionService->delete($id);

        return Redirect::back()->with('success', 'Perpanjangan sewa berhasil dihapus.');
    }

    public function approve(int $id)
    {
        $this->contractExtensionService->approve($id);

        return Redirect::back()->with('success', 'Perpanjangan sewa disetujui.');
    }

    public function reject(int $id)
    {
        $this->contractExtensionService->reject($id);

        return Redirect::back()->with('success', 'Perpanjangan sewa ditolak.');
    }

    public function cancel(int $id)
    {
        $this->contractExtensionService->cancel($id);

        return Redirect::back()->with('success', 'Perpanjangan sewa dibatalkan.');
    }
}