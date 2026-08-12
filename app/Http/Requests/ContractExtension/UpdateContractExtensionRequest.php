<?php

namespace App\Http\Requests\ContractExtension;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContractExtensionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'previous_end_date' => 'sometimes|required|date',
            'new_end_date' => 'sometimes|required|date|after:previous_end_date',
            'previous_price' => 'sometimes|required|numeric|min:0',
            'new_price' => 'sometimes|required|numeric|min:0',
            'extension_duration' => 'sometimes|required|integer|min:1',
            'notes' => 'nullable|string',
        ];
    }
}