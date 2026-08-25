<?php

namespace App\Http\Requests\Announcement;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnnouncementRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'target_type' => ['required', Rule::in(['all','property','building','floor','room','tenant'])],
            'property_id' => ['nullable',$this->currentCompanyPropertyRule()],
            'building_id' => ['nullable',$this->currentCompanyBuildingRule()],
            'floor_id' => ['nullable',$this->currentCompanyFloorRule()],
            'room_id' => ['nullable',$this->currentCompanyRoomRule()],
            'tenant_id' => ['nullable',$this->currentCompanyTenantRule()],
            'published_at' => 'nullable|date',
            'expired_at' => 'nullable|date|after:published_at',
            'is_active' => 'boolean',
        ];
    }
}
