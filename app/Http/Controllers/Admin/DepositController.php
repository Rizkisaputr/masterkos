<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Deposit\StoreDepositRequest;
use App\Http\Requests\Deposit\UpdateDepositRequest;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\PaymentMethod;
use App\Services\DepositService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepositController extends Controller
{
    public function __construct(private DepositService $depositService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'sort_field', 'sort_direction']);
        return Inertia::render('Deposits/Index', [
            'deposits' => $this->depositService->getAll($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Deposits/Create', [
            'tenants' => Tenant::select('id', 'name')->get(),
            'contracts' => RentalContract::select('id', 'contract_number')->get(),
            'rooms' => Room::select('id', 'name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $this->depositService->create([...$request->validated(), 'created_by' => auth()->id()]);
        return redirect()->route('deposits.index')->with('success', 'Deposit berhasil dicatat.');
    }

    public function show(int $id): Response
    {
        return Inertia::render('Deposits/Show', [
            'deposit' => $this->depositService->findById($id),
        ]);
    }

    public function edit(int $id): Response
    {
        $deposit = $this->depositService->findById($id);
        return Inertia::render('Deposits/Edit', [
            'deposit' => $deposit,
            'tenants' => Tenant::select('id', 'name')->get(),
            'contracts' => RentalContract::select('id', 'contract_number')->get(),
            'rooms' => Room::select('id', 'name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    public function update(UpdateDepositRequest $request, int $id): RedirectResponse
    {
        $this->depositService->update($id, $request->validated());
        return redirect()->route('deposits.index')->with('success', 'Deposit berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->depositService->delete($id);
        return redirect()->back()->with('success', 'Deposit berhasil dihapus.');
    }

    public function refund(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'deduction_amount' => 'nullable|numeric|min:0',
            'refund_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);
        $this->depositService->refund($id, $data);
        return redirect()->back()->with('success', 'Deposit berhasil direfund.');
    }
}
