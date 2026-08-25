<?php

namespace App\Http\Controllers\TenantPortal;

use App\Http\Controllers\Controller;
use App\Services\TenantPortalViewService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function __construct(private readonly TenantPortalViewService $portal) {}

    public function dashboard(): Response { return Inertia::render('TenantPortal/Dashboard', $this->portal->dashboard()); }
    public function more(): Response { return Inertia::render('TenantPortal/More'); }
    public function profile(): Response { return Inertia::render('TenantPortal/Profile', ['tenant' => $this->portal->profile()]); }
    public function room(): Response { return Inertia::render('TenantPortal/Room', ['contract' => $this->portal->room()]); }
    public function contracts(): Response { return Inertia::render('TenantPortal/Contracts/Index', ['contracts' => $this->portal->contracts()]); }
    public function contract(int $id): Response { return Inertia::render('TenantPortal/Contracts/Show', ['contract' => $this->portal->contract($id)]); }
    public function bills(Request $request): Response { return Inertia::render('TenantPortal/Bills/Index', ['bills' => $this->portal->bills($request->string('status')->toString()), 'filters' => $request->only('status')]); }
    public function bill(int $id): Response { return Inertia::render('TenantPortal/Bills/Show', ['bill' => $this->portal->bill($id)]); }
    public function payments(): Response { return Inertia::render('TenantPortal/Payments/Index', ['payments' => $this->portal->payments()]); }
    public function payment(int $id): Response { return Inertia::render('TenantPortal/Payments/Show', ['payment' => $this->portal->payment($id)]); }
    public function announcements(): Response { return Inertia::render('TenantPortal/Announcements/Index', ['announcements' => $this->portal->announcements()]); }
    public function announcement(int $id): Response { return Inertia::render('TenantPortal/Announcements/Show', ['announcement' => $this->portal->announcement($id)]); }
    public function documents(): Response { return Inertia::render('TenantPortal/Documents/Index', ['documents' => $this->portal->documents()]); }
}
