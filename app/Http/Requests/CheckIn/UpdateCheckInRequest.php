<?php

namespace App\Http\Requests\CheckIn;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCheckInRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'rental_contract_id' => 'required|exists:rental_contracts,id',
            'tenant_id' => 'required|exists:tenants,id',
            'room_id' => 'required|exists:rooms,id',
            'check_in_at' => 'required|date',
            'room_condition' => 'nullable|string',
            'initial_electricity_meter' => 'nullable|numeric|min:0',
            'initial_water_meter' => 'nullable|numeric|min:0',
            'key_quantity' => 'nullable|integer|min:0',
            'deposit_received' => 'nullable|numeric|min:0',
            'inspection_notes' => 'nullable|string',
            'handled_by' => 'nullable|exists:users,id',
        ];
    }
}
