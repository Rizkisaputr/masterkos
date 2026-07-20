<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseCategory\StoreExpenseCategoryRequest;
use App\Http\Requests\ExpenseCategory\UpdateExpenseCategoryRequest;
use App\Services\ExpenseCategoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class ExpenseCategoryController extends Controller
{
    public function __construct(private ExpenseCategoryService $expenseCategoryService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'is_active']);
        $expenseCategories = $this->expenseCategoryService->getAll($filters, $request->input('per_page', 15));
        return Inertia::render('ExpenseCategories/Index', [
            'expense_categories' => $expenseCategories,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('ExpenseCategories/Create');
    }

    public function store(StoreExpenseCategoryRequest $request)
    {
        $this->expenseCategoryService->create($request->validated());
        return Redirect::to(route('expense-categories.index'))->with('success', 'Kategori pengeluaran berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $expenseCategory = $this->expenseCategoryService->findById($id);
        return Inertia::render('ExpenseCategories/Show', ['expense_category' => $expenseCategory]);
    }

    public function edit(int $id)
    {
        $expenseCategory = $this->expenseCategoryService->findById($id);
        return Inertia::render('ExpenseCategories/Edit', ['expense_category' => $expenseCategory]);
    }

    public function update(UpdateExpenseCategoryRequest $request, int $id)
    {
        $this->expenseCategoryService->update($id, $request->validated());
        return Redirect::to(route('expense-categories.index'))->with('success', 'Kategori pengeluaran berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->expenseCategoryService->delete($id);
        return Redirect::back()->with('success', 'Kategori pengeluaran berhasil dihapus.');
    }
}
