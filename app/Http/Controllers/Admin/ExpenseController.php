<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\Property;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $expenseService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'property_id', 'category_id', 'date_from', 'date_to', 'sort_field', 'sort_direction']);
        return Inertia::render('Expenses/Index', [
            'expenses' => $this->expenseService->getAll($filters),
            'filters' => $filters,
            'properties' => Property::select('id', 'name')->get(),
            'categories' => ExpenseCategory::select('id', 'name')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Expenses/Create', [
            'properties' => Property::select('id', 'name')->get(),
            'categories' => ExpenseCategory::select('id', 'name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $this->expenseService->create([...$request->validated(), 'created_by' => auth()->id()]);
        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function show(int $id): Response
    {
        return Inertia::render('Expenses/Show', [
            'expense' => $this->expenseService->findById($id),
        ]);
    }

    public function edit(int $id): Response
    {
        $expense = $this->expenseService->findById($id);
        return Inertia::render('Expenses/Edit', [
            'expense' => $expense,
            'properties' => Property::select('id', 'name')->get(),
            'categories' => ExpenseCategory::select('id', 'name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    public function update(UpdateExpenseRequest $request, int $id): RedirectResponse
    {
        $this->expenseService->update($id, $request->validated());
        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->expenseService->delete($id);
        return redirect()->back()->with('success', 'Pengeluaran berhasil dihapus.');
    }
}
