<?php

namespace App\Http\Requests\Bill;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBillRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tenant_id' => ['required', $this->currentCompanyTenantRule()],
            'rental_contract_id' => ['required', $this->currentCompanyContractRule()],
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'room_id' => ['required', $this->currentCompanyRoomRule('property_id')],
            'billing_period_start' => 'required|date',
            'billing_period_end' => [
                'required', 'date', 'after_or_equal:billing_period_start',
                Rule::unique('bills', 'billing_period_end')
                    ->where('rental_contract_id', $this->input('rental_contract_id'))
                    ->where('billing_period_start', $this->input('billing_period_start'))
                    ->ignore($this->route('id')),
            ],
            'bill_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:bill_date',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'late_fee' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'status' => ['required', Rule::in(['draft','unpaid','partial','paid','overdue','cancelled'])],
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return ['billing_period_end.unique' => 'Tagihan untuk kontrak dan periode tersebut sudah tersedia.'];
    }
}
