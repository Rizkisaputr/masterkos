<?php

namespace App\Http\Requests\ProspectiveTenant;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use App\Enums\ProspectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateProspectiveTenantRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'property_id' => ['required', $this->currentCompanyPropertyRule()],
            'room_type_id' => ['nullable', $this->currentCompanyRoomTypeRule()],
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|in:male,female',
            'occupation' => 'nullable|string|max:255',
            'origin_city' => 'nullable|string|max:255',
            'planned_check_in_date' => 'nullable|date',
            'lead_source' => 'nullable|string|max:100',
            'status' => [new Enum(ProspectStatus::class)],
            'notes' => 'nullable|string',
        ];
    }
}
