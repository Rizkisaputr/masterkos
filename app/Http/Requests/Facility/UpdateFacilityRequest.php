<?php

namespace App\Http\Requests\Facility;

use App\Enums\FacilityType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('facilities', 'code')->ignore($this->route('id'))],
            'name' => 'required|string|max:255',
            'facility_type' => ['required', new Enum(FacilityType::class)],
            'description' => 'nullable|string',
            'additional_cost' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ];
    }
}
