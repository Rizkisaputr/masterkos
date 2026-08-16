<?php

namespace App\Http\Requests\RentalContract;

use App\Enums\ContractStatus;
use App\Enums\LateFeeType;
use App\Enums\RentalCycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rule;

class StoreRentalContractRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'tenant_id' => 'required|exists:tenants,id',
            'property_id' => 'required|exists:properties,id',
            'room_id' => [
                'required',
                Rule::exists('rooms', 'id')->where('property_id', $this->input('property_id')),
            ],
            'reservation_id' => 'nullable|exists:reservations,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'rental_cycle' => [new Enum(RentalCycle::class)],
            'rental_duration' => 'required|integer|min:1',
            'rental_price' => 'required|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'administration_fee' => 'nullable|numeric|min:0',
            'due_day' => 'nullable|integer|min:1|max:31',
            'late_fee_type' => [new Enum(LateFeeType::class)],
            'late_fee_amount' => 'nullable|numeric|min:0',
            'status' => [new Enum(ContractStatus::class)],
            'contract_file' => 'nullable|file|mimes:pdf|max:5120',
            'notes' => 'nullable|string',
            'created_by' => 'nullable|exists:users,id',
        ];
    }
}
