<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExpenseCategory;

class ExpenseCategoryService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = ExpenseCategory::query();
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('code', 'like', "%{$filters['search']}%");
            });
        }
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): ExpenseCategory
    {
        return ExpenseCategory::findOrFail($id);
    }

    public function create(array $data): ExpenseCategory
    {
        return ExpenseCategory::create($data);
    }

    public function update(int $id, array $data): ExpenseCategory
    {
        $expenseCategory = ExpenseCategory::findOrFail($id);
        $expenseCategory->update($data);
        return $expenseCategory->fresh();
    }

    public function delete(int $id): void
    {
        $expenseCategory = ExpenseCategory::findOrFail($id);
        $expenseCategory->delete();
    }

    public function getActiveList(): array
    {
        return ExpenseCategory::where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
