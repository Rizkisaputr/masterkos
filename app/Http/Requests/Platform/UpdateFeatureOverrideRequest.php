<?php

namespace App\Http\Requests\Platform;

use App\Enums\FeatureStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFeatureOverrideRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('manage platform companies') === true; }

    public function rules(): array
    {
        return [
            'feature_id' => ['required', 'integer', Rule::exists('features', 'id')->where('status', FeatureStatus::Active->value)],
            'enabled' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
