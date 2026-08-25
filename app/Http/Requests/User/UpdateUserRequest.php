<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['nullable', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
            'role' => ['nullable', 'string', Rule::exists('roles', 'name')->where(fn ($query) => $query->where('name', '!=', 'superadmin'))],
            'locations' => ['nullable', 'array'],
            'locations.*' => ['integer', Rule::exists('properties', 'id')->where('company_id', app(\App\Services\CompanyContext::class)->current()?->id ?? abort(403))],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'password' => 'Password',
            'phone' => 'No. Telepon',
            'is_active' => 'Status Aktif',
            'role' => 'Role',
            'locations' => 'Lokasi',
        ];
    }
}
