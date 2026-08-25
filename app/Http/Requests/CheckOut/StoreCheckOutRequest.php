<?php

namespace App\Http\Requests\CheckOut;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckOutRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'rental_contract_id' => [
                'required',
                $this->currentCompanyContractRule()->whereIn('status', ['active', 'expiring']),
                Rule::unique('check_outs', 'rental_contract_id'),
            ],
            'check_out_at' => 'required|date',
            'room_condition' => 'nullable|string',
            'final_electricity_meter' => 'nullable|numeric|min:0',
            'final_water_meter' => 'nullable|numeric|min:0',
            'damage_cost' => 'nullable|numeric|min:0',
            'unpaid_bill_amount' => 'nullable|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'deposit_deduction' => 'nullable|numeric|min:0',
            'deposit_refund' => 'nullable|numeric|min:0',
            'inspection_notes' => 'nullable|string',
        ];
    }
}
