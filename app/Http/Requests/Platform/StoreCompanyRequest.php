<?php

namespace App\Http\Requests\Platform;

use DateTimeZone;
use App\Enums\CompanyStatus;
use App\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage platform companies') === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('companies', 'code')],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('companies', 'slug')],
            'status' => ['required', Rule::enum(CompanyStatus::class)],
            'timezone' => ['sometimes', 'required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'owner_user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->whereNull('deleted_at')->where('status', PlanStatus::Active->value)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ];
    }
}
