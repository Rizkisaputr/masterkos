<?php

namespace App\Http\Requests\CheckOut;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCheckOutRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'rental_contract_id' => 'required|exists:rental_contracts,id',
            'tenant_id' => 'required|exists:tenants,id',
            'room_id' => 'required|exists:rooms,id',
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
