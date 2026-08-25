<?php

namespace App\Http\Controllers\TenantPortal;

use App\Http\Controllers\Controller;
use App\Services\TenantPortalViewService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function __construct(private readonly TenantPortalViewService $portal) {}

    public function document(int $id): StreamedResponse
    {
        $document = $this->portal->document($id);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, 'dokumen-'.$document->id.'.'.pathinfo($document->file_path, PATHINFO_EXTENSION));
    }

    public function contract(int $id): StreamedResponse
    {
        $contract = $this->portal->contract($id);
        abort_unless($contract->contract_file && Storage::disk('local')->exists($contract->contract_file), 404);

        return Storage::disk('local')->download($contract->contract_file, 'kontrak-'.$contract->contract_number.'.'.pathinfo($contract->contract_file, PATHINFO_EXTENSION));
    }
}
