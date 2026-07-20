<?php

declare(strict_types=1);

namespace App\Http\Requests\PaymentMethod;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('payment_methods', 'code')->ignore($this->route('id'))],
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
