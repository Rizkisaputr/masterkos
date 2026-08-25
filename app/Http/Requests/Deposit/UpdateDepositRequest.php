<?php

namespace App\Http\Requests\Deposit;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepositRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tenant_id' => ['required', $this->currentCompanyTenantRule()],
            'rental_contract_id' => ['required', $this->currentCompanyContractRule()],
            'room_id' => ['required', $this->currentCompanyRoomRule()],
            'amount' => 'required|numeric|min:0',
            'received_date' => 'required|date',
            'payment_method_id' => ['required', $this->currentCompanyPaymentMethodRule()],
            'status' => ['required', Rule::in(['unpaid','paid','held','partially_refunded','fully_refunded','forfeited'])],
            'deduction_amount' => 'nullable|numeric|min:0',
            'refund_amount' => 'nullable|numeric|min:0',
            'refund_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
