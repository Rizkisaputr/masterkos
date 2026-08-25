<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreTenantDocumentRequest;
use App\Http\Requests\Tenant\UpdateTenantDocumentRequest;
use App\Services\TenantDocumentService;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;

class TenantDocumentController extends Controller
{
    public function __construct(
        private TenantDocumentService $tenantDocumentService,
        private TenantService $tenantService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'tenant_id', 'document_type']);
        $documents = $this->tenantDocumentService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('Tenants/Documents/Index', [
            'documents' => $documents,
            'filters' => $filters,
            'documentTypes' => $this->tenantDocumentService->getDocumentTypes(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Tenants/Documents/Create', [
            'documentTypes' => $this->tenantDocumentService->getDocumentTypes(),
            'tenants' => $this->tenantService->getActiveList(),
        ]);
    }

    public function store(StoreTenantDocumentRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('tenant-documents', 'local');
        }

        $this->tenantDocumentService->create($data);

        return Redirect::to(route('tenant-documents.index'))->with('success', 'Dokumen penghuni berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $document = $this->tenantDocumentService->findById($id);

        return Inertia::render('Tenants/Documents/Show', ['document' => $document]);
    }

    public function edit(int $id)
    {
        $document = $this->tenantDocumentService->findById($id);

        return Inertia::render('Tenants/Documents/Edit', [
            'document' => $document,
            'documentTypes' => $this->tenantDocumentService->getDocumentTypes(),
            'tenants' => $this->tenantService->getActiveList(),
        ]);
    }

    public function update(UpdateTenantDocumentRequest $request, int $id)
    {
        $data = $request->validated();

        if ($request->hasFile('file')) {
            $document = $this->tenantDocumentService->findById($id);
            if ($document->file_path) {
                Storage::disk('local')->delete($document->file_path);
            }
            $data['file_path'] = $request->file('file')->store('tenant-documents', 'local');
        }

        $this->tenantDocumentService->update($id, $data);

        return Redirect::to(route('tenant-documents.index'))->with('success', 'Dokumen penghuni berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->tenantDocumentService->delete($id);

        return Redirect::back()->with('success', 'Dokumen penghuni berhasil dihapus.');
    }

    public function download(int $id)
    {
        $document = $this->tenantDocumentService->findById($id);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download(
            $document->file_path,
            'dokumen-' . $document->id . '.' . pathinfo($document->file_path, PATHINFO_EXTENSION)
        );
    }
}
