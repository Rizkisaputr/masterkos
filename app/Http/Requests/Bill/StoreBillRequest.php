<?php

namespace App\Http\Requests\Bill;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tenant_id' => ['required', $this->currentCompanyTenantRule()],
            'rental_contract_id' => 'prohibited',
            'property_id' => 'prohibited',
            'room_id' => 'prohibited',
            'billing_period_start' => 'prohibited',
            'billing_period_end' => 'prohibited',
            'bill_date' => 'prohibited',
            'due_date' => 'prohibited',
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
