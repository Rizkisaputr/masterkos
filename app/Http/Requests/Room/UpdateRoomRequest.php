<?php

namespace App\Http\Requests\Room;

use App\Enums\RoomCondition;
use App\Enums\RoomStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_id' => 'required|exists:properties,id',
            'building_id' => 'required|exists:buildings,id',
            'floor_id' => 'required|exists:floors,id',
            'room_type_id' => 'required|exists:room_types,id',
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('rooms', 'code')
                    ->where('property_id', $this->input('property_id'))
                    ->ignore($this->route('id')),
            ],
            'room_number' => [
                'nullable', 'string', 'max:20',
                Rule::unique('rooms', 'room_number')
                    ->where('building_id', $this->input('building_id'))
                    ->where('floor_id', $this->input('floor_id'))
                    ->ignore($this->route('id')),
            ],
            'name' => 'nullable|string|max:255',
            'size' => 'nullable|numeric|min:0|max:9999.99',
            'capacity' => 'nullable|integer|min:1|max:50',
            'current_price' => 'nullable|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'status' => [new Enum(RoomStatus::class)],
            'condition' => [new Enum(RoomCondition::class)],
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Kode kamar sudah digunakan pada lokasi tersebut.',
            'room_number.unique' => 'Nomor kamar sudah digunakan pada bangunan dan lantai tersebut.',
        ];
    }
}
