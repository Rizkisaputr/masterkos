<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethod\StorePaymentMethodRequest;
use App\Http\Requests\PaymentMethod\UpdatePaymentMethodRequest;
use App\Services\PaymentMethodService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class PaymentMethodController extends Controller
{
    public function __construct(private PaymentMethodService $paymentMethodService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'is_active']);
        $paymentMethods = $this->paymentMethodService->getAll($filters, $request->input('per_page', 15));
        return Inertia::render('PaymentMethods/Index', [
            'payment_methods' => $paymentMethods,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('PaymentMethods/Create');
    }

    public function store(StorePaymentMethodRequest $request)
    {
        $this->paymentMethodService->create($request->validated());
        return Redirect::to(route('payment-methods.index'))->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $paymentMethod = $this->paymentMethodService->findById($id);
        return Inertia::render('PaymentMethods/Show', ['payment_method' => $paymentMethod]);
    }

    public function edit(int $id)
    {
        $paymentMethod = $this->paymentMethodService->findById($id);
        return Inertia::render('PaymentMethods/Edit', ['payment_method' => $paymentMethod]);
    }

    public function update(UpdatePaymentMethodRequest $request, int $id)
    {
        $this->paymentMethodService->update($id, $request->validated());
        return Redirect::to(route('payment-methods.index'))->with('success', 'Metode pembayaran berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->paymentMethodService->delete($id);
        return Redirect::back()->with('success', 'Metode pembayaran berhasil dihapus.');
    }
}
