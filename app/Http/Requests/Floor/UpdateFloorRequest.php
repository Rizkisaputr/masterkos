<?php

namespace App\Http\Requests\Floor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFloorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'building_id' => 'required|exists:buildings,id',
            'floor_number' => [
                'required', 'integer', 'min:-5', 'max:200',
                Rule::unique('floors', 'floor_number')
                    ->where('building_id', $this->input('building_id'))
                    ->ignore($this->route('id')),
            ],
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return ['floor_number.unique' => 'Nomor lantai sudah digunakan pada bangunan tersebut.'];
    }
}
