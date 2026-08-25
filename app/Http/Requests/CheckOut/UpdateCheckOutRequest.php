<?php

namespace App\Http\Requests\CheckOut;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCheckOutRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'rental_contract_id' => ['required', $this->currentCompanyContractRule()],
            'tenant_id' => ['required', $this->currentCompanyTenantRule()],
            'room_id' => ['required', $this->currentCompanyRoomRule()],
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
            'handled_by' => 'nullable|exists:users,id',
        ];
    }
}
