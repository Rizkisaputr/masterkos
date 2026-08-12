<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantDocument;
use Illuminate\Support\Facades\Storage;

class TenantDocumentService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = TenantDocument::query()->with('tenant:id,name,tenant_number');

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('document_type', 'like', "%{$filters['search']}%")
                  ->orWhere('document_number', 'like', "%{$filters['search']}%")
                  ->orWhereHas('tenant', function ($q) use ($filters) {
                      $q->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('tenant_number', 'like', "%{$filters['search']}%");
                  });
            });
        }

        if (!empty($filters['tenant_id'])) {
            $query->where('tenant_id', $filters['tenant_id']);
        }

        if (!empty($filters['document_type'])) {
            $query->where('document_type', $filters['document_type']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): TenantDocument
    {
        return TenantDocument::with('tenant')->findOrFail($id);
    }

    public function create(array $data): TenantDocument
    {
        return TenantDocument::create($data);
    }

    public function update(int $id, array $data): TenantDocument
    {
        $document = TenantDocument::findOrFail($id);

        if (!empty($data['delete_file'])) {
            if ($document->file_path) {
                Storage::disk('public')->delete($document->file_path);
            }
            $data['file_path'] = null;
        }

        $document->update($data);
        return $document->fresh();
    }

    public function delete(int $id): void
    {
        $document = TenantDocument::findOrFail($id);

        if ($document->file_path) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();
    }

    public function getByTenant(int $tenantId)
    {
        return TenantDocument::where('tenant_id', $tenantId)->latest()->get();
    }

    public function getDocumentTypes(): array
    {
        return collect(\App\Enums\DocumentType::cases())
            ->mapWithKeys(fn ($type) => [$type->value => $type->label()])
            ->toArray();
    }
}