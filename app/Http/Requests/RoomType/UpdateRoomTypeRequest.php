<?php

namespace App\Http\Requests\RoomType;

use App\Enums\BathroomType;
use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateRoomTypeRequest extends FormRequest
{
    use ValidatesCompanyOwnership;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('room_types', 'code')->where('company_id', $this->currentCompanyId())->ignore($this->route('id'))],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'default_capacity' => 'nullable|integer|min:1|max:50',
            'default_size' => 'nullable|numeric|min:0|max:9999.99',
            'bathroom_type' => ['required', new Enum(BathroomType::class)],
            'daily_price' => 'nullable|numeric|min:0',
            'weekly_price' => 'nullable|numeric|min:0',
            'monthly_price' => 'nullable|numeric|min:0',
            'quarterly_price' => 'nullable|numeric|min:0',
            'semiannual_price' => 'nullable|numeric|min:0',
            'annual_price' => 'nullable|numeric|min:0',
            'default_deposit' => 'nullable|numeric|min:0',
            'administration_fee' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'facilities' => 'nullable|array',
            'facilities.*.id' => ['required', $this->currentCompanyFacilityRule()],
            'facilities.*.quantity' => 'nullable|integer|min:1',
            'facilities.*.notes' => 'nullable|string|max:255',
        ];
    }
}
