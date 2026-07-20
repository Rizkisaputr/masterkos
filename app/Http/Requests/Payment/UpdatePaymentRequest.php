<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'bill_id' => 'required|exists:bills,id',
            'tenant_id' => 'required|exists:tenants,id',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'proof_image' => 'nullable|string|max:255',
            'reference_number' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(['pending','verified','rejected','cancelled'])],
            'rejection_reason' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
