<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class ActivateTenantPortalRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('edit tenants') === true; }

    public function rules(): array
    {
        return ['email' => ['required', 'email:rfc', 'max:255']];
    }

    public function messages(): array
    {
        return ['email.required' => 'Email portal wajib diisi.', 'email.email' => 'Format email portal tidak valid.'];
    }
}
