<?php

namespace App\Http\Middleware;

use App\Services\CompanyContext;
use App\Services\EffectiveFeatureService;
use App\Services\TenantPortalContext;
use App\Support\CompanyPermissionTeamResolver;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        $companyContext = app(CompanyContext::class);
        $tenantPortalContext = app(TenantPortalContext::class);
        $portalTenant = $tenantPortalContext->currentTenant();
        if (! $portalTenant && $user && $request->routeIs('tenant-portal.*')) {
            $portalTenant = $tenantPortalContext->resolve($user);
        }
        $isTenantPortal = $portalTenant !== null;
        $currentCompany = $isTenantPortal
            ? $tenantPortalContext->currentCompany()
            : ($user ? $companyContext->resolve($user) : null);
        $roles = collect();
        $permissions = collect();
        $isPlatformSuperAdmin = false;

        if ($user) {
            setPermissionsTeamId($currentCompany?->id ?? CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $roles = $user->getRoleNames();
            $permissions = $user->getAllPermissions()->pluck('name');
            $isPlatformSuperAdmin = $user->isPlatformSuperAdmin();
            setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        // Use eager-loaded notification count to avoid N+1
        $companyId = $currentCompany?->id;
        $notificationQuery = $user && $companyId ? $user->notifications()->where('data->company_id', $companyId) : null;
        if ($notificationQuery && $portalTenant) {
            $notificationQuery->where('data->tenant_id', $portalTenant->id);
        }
        $unreadCount = $notificationQuery ? (clone $notificationQuery)->whereNull('read_at')->count() : 0;
        $recentNotifications = $notificationQuery ? (clone $notificationQuery)->latest()->take(5)->get()->map(fn ($n) => [
            'id' => $n->id,
            'type' => class_basename($n->type),
            'data' => $n->data,
            'read_at' => $n->read_at,
            'created_at' => $n->created_at->diffForHumans(),
        ]) : [];

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    ...$user->toArray(),
                    'roles' => $roles,
                    'all_permissions' => $permissions,
                    'is_platform_super_admin' => $isPlatformSuperAdmin,
                ] : null,
                'current_company' => $currentCompany,
                'companies' => $user && ! $isTenantPortal
                    ? $companyContext->accessibleCompanies($user)->map->only(['id', 'code', 'name', 'slug'])
                    : [],
                'tenant' => $portalTenant?->only(['id', 'name', 'tenant_number']),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'portal_access' => fn () => $request->session()->get('portal_access'),
            ],
            'notifications' => [
                'unread_count' => $unreadCount,
                'latest' => $recentNotifications,
            ],
            'features' => $currentCompany
                ? app(EffectiveFeatureService::class)->getEnabledFeaturesFor($currentCompany)->all()
                : [],
        ];
    }
}
