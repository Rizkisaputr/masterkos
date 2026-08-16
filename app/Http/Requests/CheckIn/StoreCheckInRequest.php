<?php

namespace App\Http\Requests\CheckIn;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckInRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'rental_contract_id' => [
                'required',
                Rule::exists('rental_contracts', 'id')->where('status', 'active'),
                Rule::unique('check_ins', 'rental_contract_id'),
            ],
            'check_in_at' => 'required|date',
            'room_condition' => 'nullable|string',
            'initial_electricity_meter' => 'nullable|numeric|min:0',
            'initial_water_meter' => 'nullable|numeric|min:0',
            'key_quantity' => 'nullable|integer|min:0',
            'deposit_received' => 'nullable|numeric|min:0',
            'inspection_notes' => 'nullable|string',
        ];
    }
}
