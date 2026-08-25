<?php

namespace App\Http\Requests\Building;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBuildingRequest extends FormRequest
{
    use ValidatesCompanyOwnership;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'code' => ['required', 'string', 'max:20', Rule::unique('buildings', 'code')->where('property_id', $this->input('property_id'))->ignore($this->route('id'))],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_floors' => 'nullable|integer|min:1|max:100',
            'is_active' => 'boolean',
        ];
    }
}
