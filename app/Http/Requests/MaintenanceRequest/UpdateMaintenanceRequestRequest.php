<?php

namespace App\Http\Requests\MaintenanceRequest;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceRequestRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'property_id' => ['required',$this->currentCompanyPropertyRule()],
            'room_id' => ['nullable',$this->currentCompanyRoomRule('property_id')],
            'tenant_id' => ['nullable',$this->currentCompanyTenantRule()],
            'category' => 'nullable|string|max:50',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => ['required', Rule::in(['low','medium','high','urgent'])],
            'status' => ['nullable', Rule::in(['reported','scheduled','in_progress','waiting_material','completed','cancelled'])],
            'scheduled_at' => 'nullable|date',
            'started_at' => 'nullable|date',
            'completed_at' => 'nullable|date',
            'assigned_to' => ['nullable',$this->currentCompanyUserRule()],
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'resolution' => 'nullable|string',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
