<?php

namespace App\Http\Controllers\TenantPortal;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\TenantPortal\StoreMaintenanceRequest;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceRequest;
use App\Services\TenantPortalContext;
use App\Services\TenantPortalViewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    public function __construct(
        private readonly TenantPortalContext $context,
        private readonly TenantPortalViewService $portal,
    ) {}

    public function index(): Response { return Inertia::render('TenantPortal/Maintenance/Index', ['requests' => $this->portal->maintenanceRequests()]); }
    public function create(): Response { return Inertia::render('TenantPortal/Maintenance/Create'); }
    public function show(int $id): Response { return Inertia::render('TenantPortal/Maintenance/Show', ['maintenance' => $this->portal->maintenanceRequest($id)]); }

    public function store(StoreMaintenanceRequest $request): RedirectResponse
    {
        $tenant = $this->context->currentTenant() ?? abort(403);
        $contract = $this->portal->currentContract();
        if (! $contract) {
            return back()->with('error', 'Kamar aktif tidak ditemukan. Hubungi pengelola kos.');
        }

        $maintenance = DB::transaction(function () use ($request, $tenant, $contract): MaintenanceRequest {
            $maintenance = MaintenanceRequest::create([
                'request_number' => 'MTN-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'property_id' => $contract->property_id,
                'room_id' => $contract->room_id,
                'tenant_id' => $tenant->id,
                'category' => $request->validated('category'),
                'title' => $request->validated('title'),
                'description' => $request->validated('description'),
                'priority' => MaintenancePriority::Medium,
                'status' => MaintenanceStatus::Reported,
                'reported_at' => now($this->context->currentCompany()?->timezone ?? 'Asia/Jakarta'),
                'created_by' => $request->user()->id,
            ]);

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                MaintenanceAttachment::create([
                    'maintenance_request_id' => $maintenance->id,
                    'file_path' => $file->store('maintenance-attachments', 'local'),
                    'file_type' => $file->getMimeType(),
                    'caption' => $file->getClientOriginalName(),
                ]);
            }

            return $maintenance;
        });

        return redirect()->route('tenant-portal.maintenance.show', $maintenance->id)
            ->with('success', 'Keluhan berhasil dikirim kepada pengelola kos.');
    }
}
