<?php

declare(strict_types=1);

namespace App\Http\Requests\PaymentMethod;

use App\Http\Requests\Concerns\ValidatesCompanyOwnership;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentMethodRequest extends FormRequest
{
    use ValidatesCompanyOwnership;
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required','string','max:20',Rule::unique('payment_methods','code')->where('company_id',$this->currentCompanyId())],
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:30',
            'account_name' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:100',
            'instructions' => 'nullable|string',
            'is_active' => 'boolean',
        ];
    }
}
