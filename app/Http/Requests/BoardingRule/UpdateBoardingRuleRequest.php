<?php

namespace App\Http\Requests\BoardingRule;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBoardingRuleRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'property_id' => ['required', \Illuminate\Validation\Rule::exists('properties', 'id')->where('company_id', app(\App\Services\CompanyContext::class)->current()?->id ?? abort(403))],
            'title' => ['required', 'string', 'max:255', Rule::unique('boarding_rules')->ignore($this->route('id'))->where(fn ($query) => $query->where('property_id', $this->property_id)->whereNull('deleted_at'))],
            'content' => ['required', 'string'], 'effective_date' => ['nullable', 'date'],
            'sanction' => ['nullable', 'string'], 'is_active' => ['required', 'boolean'],
        ];
    }
}
