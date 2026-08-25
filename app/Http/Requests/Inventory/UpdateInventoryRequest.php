<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventoryRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'property_id' => ['required',$this->currentCompanyPropertyRule()],
            'room_id' => ['nullable',$this->currentCompanyRoomRule('property_id')],
            'code' => ['required', 'string', 'max:50', Rule::unique('inventories', 'code')->where('property_id',$this->input('property_id'))->ignore($this->route('id'))],
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:50',
            'quantity' => 'required|integer|min:0',
            'unit' => 'nullable|string|max:30',
            'condition' => 'nullable|string|max:30',
            'purchase_date' => 'nullable|date',
            'purchase_price' => 'nullable|numeric|min:0',
            'warranty_expired_at' => 'nullable|date',
            'status' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
