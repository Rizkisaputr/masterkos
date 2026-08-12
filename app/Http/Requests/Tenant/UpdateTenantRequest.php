<?php

namespace App\Http\Requests\Tenant;

use App\Enums\TenantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('tenants', 'user_id')->ignore($this->route('id'))],
            'name' => 'required|string|max:255',
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('tenants', 'identity_number')->ignore($this->route('id'))],
            'identity_card_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'origin_address' => 'nullable|string',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'occupation' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'vehicle_number' => 'nullable|string|max:20',
            'vehicle_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'status' => [new Enum(TenantStatus::class)],
            'notes' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => 'Akun pengguna sudah terhubung dengan penghuni lain.',
            'identity_number.unique' => 'Nomor identitas sudah terdaftar.',
        ];
    }
}
