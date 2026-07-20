<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Models\Bill;
use App\Models\Tenant;
use App\Models\PaymentMethod;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'sort_field', 'sort_direction']);
        return Inertia::render('Payments/Index', [
            'payments' => $this->paymentService->getAll($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Payments/Create', [
            'bills' => Bill::select('id', 'bill_number')->unpaid()->get(),
            'tenants' => Tenant::select('id', 'name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->paymentService->create([...$request->validated(), 'created_by' => auth()->id()]);
        return redirect()->route('payments.index')->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function show(int $id): Response
    {
        return Inertia::render('Payments/Show', [
            'payment' => $this->paymentService->findById($id),
        ]);
    }

    public function edit(int $id): Response
    {
        $payment = $this->paymentService->findById($id);
        return Inertia::render('Payments/Edit', [
            'payment' => $payment,
            'bills' => Bill::select('id', 'bill_number')->get(),
            'tenants' => Tenant::select('id', 'name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    public function update(UpdatePaymentRequest $request, int $id): RedirectResponse
    {
        $this->paymentService->update($id, $request->validated());
        return redirect()->route('payments.index')->with('success', 'Pembayaran berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->paymentService->delete($id);
        return redirect()->back()->with('success', 'Pembayaran berhasil dihapus.');
    }
}
