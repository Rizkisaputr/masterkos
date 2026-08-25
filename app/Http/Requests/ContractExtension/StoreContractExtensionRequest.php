<?php

namespace App\Http\Requests\ContractExtension;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use App\Enums\ContractExtensionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreContractExtensionRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'rental_contract_id' => ['required', $this->currentCompanyContractRule()],
            'previous_end_date' => 'required|date',
            'new_end_date' => 'required|date|after:previous_end_date',
            'previous_price' => 'required|numeric|min:0',
            'new_price' => 'required|numeric|min:0',
            'extension_duration' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ];
    }
}
