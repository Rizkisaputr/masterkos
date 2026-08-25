<?php

namespace App\Http\Requests\Reservation;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use App\Enums\RentalCycle;
use App\Enums\ReservationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'prospective_tenant_id' => ['required', $this->currentCompanyProspectiveTenantRule('property_id')],
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'room_id' => [
                'required',
                $this->currentCompanyRoomRule('property_id')
                    ->where('status', 'available'),
            ],
            'planned_check_in_date' => 'required|date',
            'planned_check_out_date' => 'nullable|date|after_or_equal:planned_check_in_date',
            'rental_cycle' => [new Enum(RentalCycle::class)],
            'rental_duration' => 'nullable|integer|min:1',
            'rental_price' => 'required|numeric|min:0',
            'down_payment' => 'nullable|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'payment_deadline' => 'nullable|date',
            'status' => [new Enum(ReservationStatus::class)],
            'notes' => 'nullable|string',
            'created_by' => 'nullable|exists:users,id',
        ];
    }

    public function messages(): array
    {
        return [
            'prospective_tenant_id.required' => 'Calon penghuni wajib dipilih.',
            'room_id.required' => 'Kamar wajib dipilih.',
            'room_id.exists' => 'Kamar tidak tersedia pada properti yang dipilih.',
            'planned_check_in_date.required' => 'Rencana check-in wajib diisi.',
            'rental_price.required' => 'Harga sewa wajib diisi.',
        ];
    }
}
