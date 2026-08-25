<?php

namespace App\Http\Requests\Platform;

use App\Enums\CompanyMembershipType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyMembershipRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('manage platform companies') === true; }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'membership_type' => ['required', Rule::enum(CompanyMembershipType::class)],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
