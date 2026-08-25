<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'payment_method_id' => ['required', $this->currentCompanyPaymentMethodRule()],
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'proof_image' => 'nullable|string|max:255',
            'reference_number' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(['pending','verified','rejected','cancelled'])],
            'rejection_reason' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
