<?php

namespace App\Http\Requests\Deposit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepositRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tenant_id' => 'required|exists:tenants,id',
            'rental_contract_id' => 'required|exists:rental_contracts,id',
            'room_id' => 'required|exists:rooms,id',
            'amount' => 'required|numeric|min:0',
            'received_date' => 'required|date',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'status' => ['required', Rule::in(['unpaid','paid','held','partially_refunded','fully_refunded','forfeited'])],
            'deduction_amount' => 'nullable|numeric|min:0',
            'refund_amount' => 'nullable|numeric|min:0',
            'refund_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
