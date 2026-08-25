<?php

namespace App\Http\Requests\Platform;

use App\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignCompanyPlanRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('manage platform companies') === true; }

    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('status', PlanStatus::Active->value)->whereNull('deleted_at')],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
