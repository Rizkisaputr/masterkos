<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return Expense::query()
            ->with(['property', 'expenseCategory', 'paymentMethod', 'approvedBy'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('expense_number', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhere('recipient', 'like', "%{$s}%");
            }))
            ->when($filters['property_id'] ?? null, fn($q, $v) => $q->where('property_id', $v))
            ->when($filters['category_id'] ?? null, fn($q, $v) => $q->where('expense_category_id', $v))
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Expense
    {
        return Expense::with(['property', 'expenseCategory', 'paymentMethod', 'approvedBy', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $data['expense_number'] = $data['expense_number'] ?? 'EXP-' . strtoupper(uniqid());
            return Expense::create($data);
        });
    }

    public function update(int $id, array $data): Expense
    {
        return DB::transaction(function () use ($id, $data) {
            $expense = Expense::findOrFail($id);
            $expense->update($data);
            return $expense->fresh();
        });
    }

    public function delete(int $id): void
    {
        Expense::findOrFail($id)->delete();
    }

    public function approve(int $id, int $userId): Expense
    {
        return DB::transaction(function () use ($id, $userId) {
            $expense = Expense::findOrFail($id);
            $expense->update([
                'approved_by' => $userId,
                'approved_at' => now(),
                'status' => 'approved',
            ]);
            return $expense->fresh();
        });
    }
}
