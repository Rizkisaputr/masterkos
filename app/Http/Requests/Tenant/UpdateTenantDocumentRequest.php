<?php

namespace App\Http\Requests\Tenant;

use App\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateTenantDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tenant_id' => 'required|exists:tenants,id',
            'document_type' => ['required', new Enum(DocumentType::class)],
            'document_number' => 'nullable|string|max:100',
            'file' => 'nullable|file|max:10240',
            'expired_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ];
    }
}