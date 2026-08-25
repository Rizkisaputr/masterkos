<?php

namespace App\Http\Controllers\TenantPortal;

use App\Http\Controllers\Controller;
use App\Services\TenantPortalViewService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(private readonly TenantPortalViewService $portal) {}

    public function index(): Response { return Inertia::render('TenantPortal/Notifications/Index', ['notifications' => $this->portal->notifications()]); }

    public function read(string $id): RedirectResponse
    {
        $notification = $this->portal->notification($id);
        $notification->markAsRead();

        return back();
    }

    public function readAll(): RedirectResponse
    {
        $this->portal->markAllNotificationsAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
