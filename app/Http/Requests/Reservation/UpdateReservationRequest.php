<?php

namespace App\Http\Requests\Reservation;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use App\Enums\RentalCycle;
use App\Enums\ReservationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateReservationRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'prospective_tenant_id' => ['nullable', $this->currentCompanyProspectiveTenantRule('property_id')],
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'room_id' => ['nullable', $this->currentCompanyRoomRule('property_id')],
            'planned_check_in_date' => 'nullable|date',
            'planned_check_out_date' => 'nullable|date|after_or_equal:planned_check_in_date',
            'rental_cycle' => [new Enum(RentalCycle::class)],
            'rental_duration' => 'nullable|integer|min:1',
            'rental_price' => 'nullable|numeric|min:0',
            'down_payment' => 'nullable|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'payment_deadline' => 'nullable|date',
            'status' => [new Enum(ReservationStatus::class)],
            'notes' => 'nullable|string',
        ];
    }
}
