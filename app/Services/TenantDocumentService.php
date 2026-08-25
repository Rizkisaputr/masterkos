<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantDocument;
use Illuminate\Support\Facades\Storage;

class TenantDocumentService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    private function query()
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return TenantDocument::query()->whereHas('tenant', fn ($q) => $q->where('company_id', $companyId));
    }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query()->with('tenant:id,name,tenant_number');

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
        return $this->query()->with('tenant')->findOrFail($id);
    }

    public function create(array $data): TenantDocument
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        Tenant::where('company_id', $companyId)->findOrFail($data['tenant_id']);
        return TenantDocument::create($data);
    }

    public function update(int $id, array $data): TenantDocument
    {
        $document = $this->query()->findOrFail($id);

        if (!empty($data['delete_file'])) {
            if ($document->file_path) {
                Storage::disk('local')->delete($document->file_path);
            }
            $data['file_path'] = null;
        }

        $document->update($data);
        return $document->fresh();
    }

    public function delete(int $id): void
    {
        $document = $this->query()->findOrFail($id);

        if ($document->file_path) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();
    }

    public function getByTenant(int $tenantId)
    {
        return $this->query()->where('tenant_id', $tenantId)->latest()->get();
    }

    public function getDocumentTypes(): array
    {
        return collect(\App\Enums\DocumentType::cases())
            ->mapWithKeys(fn ($type) => [$type->value => $type->label()])
            ->toArray();
    }
}
