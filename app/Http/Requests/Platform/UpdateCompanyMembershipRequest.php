<?php

namespace App\Http\Requests\Platform;

use App\Enums\CompanyMembershipStatus;
use App\Enums\CompanyMembershipType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyMembershipRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('manage platform companies') === true; }

    public function rules(): array
    {
        return [
            'membership_type' => ['required', Rule::enum(CompanyMembershipType::class)],
            'status' => ['required', Rule::enum(CompanyMembershipStatus::class)],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
