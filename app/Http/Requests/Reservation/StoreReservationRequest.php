<?php

namespace App\Http\Requests\Reservation;

use App\Enums\RentalCycle;
use App\Enums\ReservationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'prospective_tenant_id' => 'nullable|exists:prospective_tenants,id',
            'property_id' => 'required|exists:properties,id',
            'room_id' => 'nullable|exists:rooms,id',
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
            'created_by' => 'nullable|exists:users,id',
        ];
    }
}
