<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ArrearController;
use App\Http\Controllers\Admin\BillController;
use App\Http\Controllers\Admin\BoardingRuleController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\CheckOutController;
use App\Http\Controllers\Admin\ContractExtensionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepositController;
use App\Http\Controllers\Admin\ExpenseCategoryController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\FloorController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MaintenanceRequestController;
use App\Http\Controllers\Admin\MeterReadingController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\ProspectiveTenantController;
use App\Http\Controllers\Admin\RentalContractController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomTransferController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\TenantPortalAccountController;
use App\Http\Controllers\Admin\TenantDocumentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CompanyContextController;
use App\Http\Controllers\ProfileController;
use App\Services\BuildingService;
use App\Services\FloorService;
use App\Http\Controllers\TenantPortal\DownloadController as TenantPortalDownloadController;
use App\Http\Controllers\TenantPortal\MaintenanceController as TenantPortalMaintenanceController;
use App\Http\Controllers\TenantPortal\NotificationController as TenantPortalNotificationController;
use App\Http\Controllers\TenantPortal\PortalController as TenantPortalController;
use App\Http\Controllers\Platform\CompanyController as PlatformCompanyController;
use App\Http\Controllers\Platform\CompanyEntitlementController;
use App\Http\Controllers\Platform\CompanyMembershipController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Services\AuthenticatedRedirectService;

Route::get('/', function (Request $request, AuthenticatedRedirectService $redirects) {
    return $request->user()
        ? $redirects->redirect($request->user())
        : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['company.context', 'feature.access:dashboard'])->name('dashboard');
});

Route::prefix('saya')->name('tenant-portal.')->middleware(['auth', 'verified', 'tenant.portal.context'])->group(function () {
    Route::get('/', [TenantPortalController::class, 'dashboard'])->middleware('permission:tenant.dashboard')->name('dashboard');
    Route::get('/lainnya', [TenantPortalController::class, 'more'])->middleware('permission:tenant.dashboard')->name('more');
    Route::get('/profil', [TenantPortalController::class, 'profile'])->middleware('permission:tenant.profile.view')->name('profile');
    Route::get('/kamar', [TenantPortalController::class, 'room'])->middleware('permission:tenant.room.view')->name('room');
    Route::get('/kontrak', [TenantPortalController::class, 'contracts'])->middleware('permission:tenant.contract.view')->name('contracts.index');
    Route::get('/kontrak/{id}', [TenantPortalController::class, 'contract'])->middleware('permission:tenant.contract.view')->name('contracts.show');
    Route::get('/kontrak/{id}/download', [TenantPortalDownloadController::class, 'contract'])->middleware('permission:tenant.contract.view')->name('contracts.download');
    Route::get('/tagihan', [TenantPortalController::class, 'bills'])->middleware('permission:tenant.bill.view')->name('bills.index');
    Route::get('/tagihan/{id}', [TenantPortalController::class, 'bill'])->middleware('permission:tenant.bill.view')->name('bills.show');
    Route::get('/pembayaran', [TenantPortalController::class, 'payments'])->middleware('permission:tenant.payment.view')->name('payments.index');
    Route::get('/pembayaran/{id}', [TenantPortalController::class, 'payment'])->middleware('permission:tenant.payment.view')->name('payments.show');
    Route::get('/pengumuman', [TenantPortalController::class, 'announcements'])->middleware('permission:tenant.announcement.view')->name('announcements.index');
    Route::get('/pengumuman/{id}', [TenantPortalController::class, 'announcement'])->middleware('permission:tenant.announcement.view')->name('announcements.show');
    Route::get('/keluhan', [TenantPortalMaintenanceController::class, 'index'])->middleware('permission:tenant.maintenance.view')->name('maintenance.index');
    Route::get('/keluhan/buat', [TenantPortalMaintenanceController::class, 'create'])->middleware('permission:tenant.maintenance.create')->name('maintenance.create');
    Route::post('/keluhan', [TenantPortalMaintenanceController::class, 'store'])->middleware('permission:tenant.maintenance.create')->name('maintenance.store');
    Route::get('/keluhan/{id}', [TenantPortalMaintenanceController::class, 'show'])->middleware('permission:tenant.maintenance.view')->name('maintenance.show');
    Route::get('/dokumen', [TenantPortalController::class, 'documents'])->middleware('permission:tenant.document.view')->name('documents.index');
    Route::get('/dokumen/{id}/download', [TenantPortalDownloadController::class, 'document'])->middleware('permission:tenant.document.view')->name('documents.download');
    Route::get('/notifikasi', [TenantPortalNotificationController::class, 'index'])->middleware('permission:tenant.notification.view')->name('notifications.index');
    Route::post('/notifikasi/read-all', [TenantPortalNotificationController::class, 'readAll'])->middleware('permission:tenant.notification.view')->name('notifications.read-all');
    Route::post('/notifikasi/{id}/read', [TenantPortalNotificationController::class, 'read'])->middleware('permission:tenant.notification.view')->name('notifications.read');
});

Route::middleware('auth')->group(function () {
    Route::put('/current-company', [CompanyContextController::class, 'update'])
        ->name('companies.current.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Resource Routes with Permission Middleware ──
    $resources = [
        'properties' => ['module' => 'properties', 'feature' => 'properties', 'controller' => PropertyController::class],
        'buildings' => ['module' => 'buildings', 'feature' => 'buildings', 'controller' => BuildingController::class],
        'floors' => ['module' => 'floors', 'feature' => 'floors', 'controller' => FloorController::class],
        'room-types' => ['module' => 'room types', 'feature' => 'room_types', 'controller' => RoomTypeController::class],
        'facilities' => ['module' => 'facilities', 'feature' => 'facilities', 'controller' => FacilityController::class],
        'rooms' => ['module' => 'rooms', 'feature' => 'rooms', 'controller' => RoomController::class],
        'prospective-tenants' => ['module' => 'prospective tenants', 'feature' => 'prospective_tenants', 'controller' => ProspectiveTenantController::class],
        'reservations' => ['module' => 'reservations', 'feature' => 'reservations', 'controller' => ReservationController::class],
        'tenants' => ['module' => 'tenants', 'feature' => 'tenants', 'controller' => TenantController::class],
        'tenant-documents' => ['module' => 'tenant documents', 'feature' => 'tenant_documents', 'controller' => TenantDocumentController::class],
        'rental-contracts' => ['module' => 'contracts', 'feature' => 'rental_contracts', 'controller' => RentalContractController::class],
        'check-ins' => ['module' => 'check-ins', 'feature' => 'check_ins', 'controller' => CheckInController::class],
        'check-outs' => ['module' => 'check-outs', 'feature' => 'check_outs', 'controller' => CheckOutController::class],
        'meter-readings' => ['module' => 'meter readings', 'feature' => 'meter_readings', 'controller' => MeterReadingController::class],
        'bills' => ['module' => 'bills', 'feature' => 'billing', 'controller' => BillController::class],
        'payments' => ['module' => 'payments', 'feature' => 'payments', 'controller' => PaymentController::class],
        'deposits' => ['module' => 'deposits', 'feature' => 'deposits', 'controller' => DepositController::class],
        'expenses' => ['module' => 'expenses', 'feature' => 'expenses', 'controller' => ExpenseController::class],
        'maintenance-requests' => ['module' => 'maintenance', 'feature' => 'maintenance', 'controller' => MaintenanceRequestController::class],
        'announcements' => ['module' => 'announcements', 'feature' => 'announcements', 'controller' => AnnouncementController::class],
        'boarding-rules' => ['module' => 'boarding rules', 'feature' => 'boarding_rules', 'controller' => BoardingRuleController::class],
        'inventories' => ['module' => 'inventories', 'feature' => 'inventory', 'controller' => InventoryController::class],
        'users' => ['module' => 'users', 'feature' => 'company_users', 'controller' => UserController::class],
        'roles' => ['module' => 'roles', 'feature' => 'company_roles', 'controller' => RoleController::class],
    ];

    // Refund route (added before foreach because it uses the same controller prefix pattern)
    Route::post('/deposits/{id}/refund', [DepositController::class, 'refund'])
        ->middleware(['company.context', 'feature.access:deposits', 'permission:refund deposits'])
        ->name('deposits.refund');

    Route::get('/arrears', [ArrearController::class, 'index'])
        ->middleware(['company.context', 'feature.access:arrears', 'permission:view bills'])
        ->name('arrears.index');

    Route::get('/payments/tenant-context/{tenant}', [PaymentController::class, 'tenantContext'])
        ->whereNumber('tenant')
        ->middleware(['company.context', 'feature.access:payments', 'permission:create payments'])
        ->name('payments.tenant-context');

    Route::get('/bills/tenant-context/{tenant}', [BillController::class, 'tenantContext'])
        ->whereNumber('tenant')
        ->middleware(['company.context', 'feature.access:billing', 'permission:create bills'])
        ->name('bills.tenant-context');

    Route::prefix('tenants/{tenant}/portal')->name('tenants.portal.')->controller(TenantPortalAccountController::class)
        ->middleware(['company.context', 'permission:edit tenants'])->group(function () {
            Route::post('/activate', 'activate')->middleware('throttle:6,1')->name('activate');
            Route::post('/reset-password', 'resetPassword')->middleware('throttle:6,1')->name('reset-password');
            Route::post('/print-access', 'printAccess')->middleware('throttle:12,1')->name('print-access');
            Route::post('/deactivate', 'deactivate')->name('deactivate');
            Route::post('/reactivate', 'reactivate')->name('reactivate');
        });

    Route::prefix('contract-extensions')->name('contract-extensions.')->controller(ContractExtensionController::class)
        ->middleware(['company.context', 'feature.access:contract_extensions'])->group(function () {
        Route::post('/{id}/approve', 'approve')->middleware('permission:approve contract extensions')->name('approve');
        Route::post('/{id}/reject', 'reject')->middleware('permission:reject contract extensions')->name('reject');
        Route::post('/{id}/cancel', 'cancel')->middleware('permission:cancel contract extensions')->name('cancel');
        Route::get('/', 'index')->middleware('permission:view contract extensions')->name('index');
        Route::get('/create', 'create')->middleware('permission:create contract extensions')->name('create');
        Route::post('/', 'store')->middleware('permission:create contract extensions')->name('store');
        Route::get('/{id}', 'show')->middleware('permission:view contract extensions')->name('show');
        Route::get('/{id}/edit', 'edit')->middleware('permission:edit contract extensions')->name('edit');
        Route::put('/{id}', 'update')->middleware('permission:edit contract extensions')->name('update');
        Route::delete('/{id}', 'destroy')->middleware('permission:delete contract extensions')->name('destroy');
    });

    Route::prefix('room-transfers')->name('room-transfers.')->controller(RoomTransferController::class)
        ->middleware(['company.context', 'feature.access:room_transfers'])->group(function () {
        Route::post('/{id}/approve', 'approve')->middleware('permission:approve room transfers')->name('approve');
        Route::post('/{id}/cancel', 'cancel')->middleware('permission:cancel room transfers')->name('cancel');
        Route::get('/', 'index')->middleware('permission:view room transfers')->name('index');
        Route::get('/create', 'create')->middleware('permission:create room transfers')->name('create');
        Route::post('/', 'store')->middleware('permission:create room transfers')->name('store');
        Route::get('/{id}', 'show')->middleware('permission:view room transfers')->name('show');
        Route::get('/{id}/edit', 'edit')->middleware('permission:edit room transfers')->name('edit');
        Route::put('/{id}', 'update')->middleware('permission:edit room transfers')->name('update');
        Route::delete('/{id}', 'destroy')->middleware('permission:delete room transfers')->name('destroy');
    });

    foreach ($resources as $uri => $cfg) {
        $m = $cfg['module'];
        $feature = $cfg['feature'];
        $contextMiddleware = in_array($uri, ['properties', 'buildings', 'floors', 'room-types', 'facilities', 'rooms', 'prospective-tenants', 'reservations', 'tenants', 'tenant-documents', 'rental-contracts', 'check-ins', 'check-outs', 'meter-readings', 'bills', 'payments', 'deposits', 'expenses', 'maintenance-requests', 'inventories', 'announcements', 'boarding-rules', 'users', 'roles'], true)
            ? ['company.context', "feature.access:{$feature}"]
            : [];

        Route::name("{$uri}.")->prefix($uri)->controller($cfg['controller'])->middleware($contextMiddleware)->group(function () use ($m) {
            Route::get('/', 'index')->middleware("permission:view {$m}")->name('index');
            Route::get('/create', 'create')->middleware("permission:create {$m}")->name('create');
            Route::post('/', 'store')->middleware("permission:create {$m}")->name('store');
            Route::get('/{id}', 'show')->middleware("permission:view {$m}")->name('show');
            Route::get('/{id}/edit', 'edit')->middleware("permission:edit {$m}")->name('edit');
            Route::put('/{id}', 'update')->middleware("permission:edit {$m}")->name('update');
            Route::delete('/{id}', 'destroy')->middleware("permission:delete {$m}")->name('destroy');
        });
    }

    Route::get('/tenant-documents/{id}/download', [TenantDocumentController::class, 'download'])
        ->middleware(['company.context', 'feature.access:tenant_documents', 'permission:view tenant documents'])
        ->name('tenant-documents.download');

    // Settings
    Route::resource('expense-categories', ExpenseCategoryController::class)->parameters(['expense-categories' => 'id'])->middleware(['company.context', 'feature.access:expense_categories']);
    Route::resource('payment-methods', PaymentMethodController::class)->parameters(['payment-methods' => 'id'])->middleware(['company.context', 'feature.access:payment_methods']);

    // Reports
    Route::get('/reports/occupancy', [ReportController::class, 'occupancy'])->middleware(['company.context', 'feature.access:occupancy_reports', 'permission:view reports'])->name('reports.occupancy');
    Route::get('/reports/financial', [ReportController::class, 'financial'])->middleware(['company.context', 'feature.access:financial_reports', 'permission:view reports'])->name('reports.financial');
    Route::get('/reports/tenants', [ReportController::class, 'tenants'])->middleware(['company.context', 'feature.access:tenant_reports', 'permission:view reports'])->name('reports.tenants');
    Route::get('/reports/maintenance', [ReportController::class, 'maintenance'])->middleware(['company.context', 'feature.access:maintenance_reports', 'permission:view reports'])->name('reports.maintenance');
    Route::get('/reports/payments', [ReportController::class, 'payments'])->middleware(['company.context', 'feature.access:payment_reports', 'permission:view reports'])->name('reports.payments');
    Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->middleware(['company.context', 'feature.access:financial_reports', 'permission:view reports'])->name('reports.profit-loss');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->middleware(['company.context', 'feature.access:inventory_reports', 'permission:view reports'])->name('reports.inventory');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->middleware(['company.context', 'feature.access:report_exports', 'permission:export reports'])->name('reports.export.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware(['company.context', 'feature.access:report_exports', 'permission:export reports'])->name('reports.export.pdf');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware(['company.context', 'feature.access:notifications', 'permission:view notifications'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->middleware(['company.context', 'feature.access:notifications', 'permission:view notifications'])->name('notifications.mark-as-read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->middleware(['company.context', 'feature.access:notifications', 'permission:view notifications'])->name('notifications.mark-all-as-read');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->middleware(['company.context', 'feature.access:notifications', 'permission:view notifications'])->name('notifications.latest');

    $settingFeatures = 'feature.access:company_profile,payment_accounts,contract_templates,late_fee_settings';
    Route::get('/settings/{group}', [SettingController::class, 'edit'])->middleware(['company.context', $settingFeatures, 'permission:edit settings'])->name('settings.edit');
    Route::put('/settings/{group}', [SettingController::class, 'update'])->middleware(['company.context', $settingFeatures, 'permission:edit settings'])->name('settings.update');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:view activity logs')->name('activity-logs.index');
    Route::delete('/activity-logs/{id}', [ActivityLogController::class, 'destroy'])->middleware('permission:delete activity logs')->name('activity-logs.destroy');

    // API-style routes for dynamic selects
    Route::get('/api/buildings/by-property/{propertyId}', function (BuildingService $buildingService, int $propertyId) {
        return response()->json($buildingService->getByProperty($propertyId));
    })->middleware(['company.context', 'feature.access:buildings'])->name('api.buildings.by-property');

    Route::get('/api/floors/by-building/{buildingId}', function (FloorService $floorService, int $buildingId) {
        return response()->json($floorService->getByBuilding($buildingId));
    })->middleware(['company.context', 'feature.access:floors'])->name('api.floors.by-building');
});

Route::prefix('platform')->name('platform.')->middleware(['auth', 'permission:manage platform companies'])->group(function () {
    Route::get('/companies', [PlatformCompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/create', [PlatformCompanyController::class, 'create'])->name('companies.create');
    Route::post('/companies', [PlatformCompanyController::class, 'store'])->name('companies.store');
    Route::get('/companies/{company}', [PlatformCompanyController::class, 'show'])->name('companies.show');
    Route::put('/companies/{company}/plan', [CompanyEntitlementController::class, 'assignPlan'])->name('companies.plan.update');
    Route::put('/companies/{company}/feature-override', [CompanyEntitlementController::class, 'updateOverride'])->name('companies.feature-overrides.update');
    Route::delete('/companies/{company}/feature-overrides/{feature}', [CompanyEntitlementController::class, 'destroyOverride'])->name('companies.feature-overrides.destroy');
    Route::post('/companies/{company}/memberships', [CompanyMembershipController::class, 'store'])->name('companies.memberships.store');
    Route::put('/companies/{company}/memberships/{membership}', [CompanyMembershipController::class, 'update'])->name('companies.memberships.update');
});

require __DIR__.'/auth.php';
