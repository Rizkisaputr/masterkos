<?php

namespace App\Http\Requests\Tenant;

use App\Enums\HistoricalMoveInDatePrecision;
use App\Enums\TenantStatus;
use App\Enums\RoomStatus;
use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreTenantRequest extends FormRequest
{
    use ValidatesCompanyOwnership;

    protected function prepareForValidation(): void
    {
        $precision = $this->input('historical_move_in_date_precision', 'unknown');
        $this->merge([
            'historical_move_in_date_precision' => $precision,
            'historical_move_in_date' => $precision === 'unknown' ? null : $this->input('historical_move_in_date'),
        ]);
    }

    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'identity_number' => 'nullable|string|max:50|unique:tenants,identity_number',
            'identity_card_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'historical_move_in_date_precision' => ['required', new Enum(HistoricalMoveInDatePrecision::class)],
            'historical_move_in_date' => [
                'nullable', 'date',
                'required_if:historical_move_in_date_precision,actual,estimated',
                'prohibited_if:historical_move_in_date_precision,unknown',
            ],
            'gender' => 'nullable|in:male,female',
            'origin_address' => 'nullable|string',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'occupation' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'vehicle_number' => 'nullable|string|max:20',
            'vehicle_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'status' => [new Enum(TenantStatus::class)],
            'notes' => 'nullable|string',
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'room_id' => [
                'required',
                $this->currentCompanyRoomRule('property_id')->where('status', RoomStatus::Available->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'identity_number.unique' => 'Nomor identitas sudah terdaftar.',
            'historical_move_in_date.required_if' => 'Tanggal masuk harus diisi untuk data aktual atau perkiraan.',
            'historical_move_in_date.prohibited_if' => 'Tanggal masuk harus kosong jika riwayat tanggal tidak diketahui.',
            'room_id.exists' => 'Kamar tidak tersedia atau sudah ditempati penghuni lain.',
        ];
    }
}
