<?php

namespace App\Http\Requests\Expense;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExpenseRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'expense_category_id' => ['required', $this->currentCompanyExpenseCategoryRule()],
            'expense_date' => 'required|date',
            'description' => 'required|string|max:500',
            'amount' => 'required|numeric|min:0',
            'payment_method_id' => ['required', $this->currentCompanyPaymentMethodRule()],
            'recipient' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
