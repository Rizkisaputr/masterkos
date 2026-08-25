<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query(){ $id=$this->companyContext->current()?->id??abort(403); return Expense::query()->whereHas('property',fn($q)=>$q->where('company_id',$id)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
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
        return $this->query()->with(['property', 'expenseCategory', 'paymentMethod', 'approvedBy', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $this->validateOwnership($data);
            $data['expense_number'] = $data['expense_number'] ?? 'EXP-' . strtoupper(uniqid());
            return Expense::create($data);
        });
    }

    public function update(int $id, array $data): Expense
    {
        return DB::transaction(function () use ($id, $data) {
            $expense = $this->query()->findOrFail($id); $this->validateOwnership($data);
            $expense->update($data);
            return $expense->fresh();
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function approve(int $id, int $userId): Expense
    {
        return DB::transaction(function () use ($id, $userId) {
            $expense = $this->query()->findOrFail($id);
            $expense->update([
                'approved_by' => $userId,
                'approved_at' => now(),
                'status' => 'approved',
            ]);
            return $expense->fresh();
        });
    }
    public function getOptions():array { $id=$this->companyContext->current()?->id??abort(403); return ['properties'=>\App\Models\Property::where('company_id',$id)->get(['id','name']),'categories'=>\App\Models\ExpenseCategory::where('company_id',$id)->get(['id','name']),'paymentMethods'=>\App\Models\PaymentMethod::where('company_id',$id)->where('is_active',true)->get(['id','name'])]; }
    private function validateOwnership(array $data):void { $id=$this->companyContext->current()?->id??abort(403); if(!\App\Models\Property::where('company_id',$id)->whereKey($data['property_id'])->exists()||!\App\Models\ExpenseCategory::where('company_id',$id)->whereKey($data['expense_category_id'])->exists()||!\App\Models\PaymentMethod::where('company_id',$id)->whereKey($data['payment_method_id'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['property_id'=>'Properti, kategori, atau metode pembayaran tidak sesuai Company.']); }
}
