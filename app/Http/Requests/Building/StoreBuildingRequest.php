<?php

namespace App\Http\Requests\Building;

use Illuminate\Foundation\Http\FormRequest;

class StoreBuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_id' => 'required|exists:properties,id',
            'code' => 'required|string|max:20|unique:buildings,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_floors' => 'nullable|integer|min:1|max:100',
            'is_active' => 'boolean',
        ];
    }
}
