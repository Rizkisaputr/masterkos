<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\BillController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\CheckOutController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepositController;
use App\Http\Controllers\Admin\ExpenseCategoryController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\FloorController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MaintenanceRequestController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\ProspectiveTenantController;
use App\Http\Controllers\Admin\RentalContractController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ContractExtensionController;
use App\Http\Controllers\Admin\RoomTransferController;
use App\Http\Controllers\Admin\TenantDocumentController;
use App\Http\Controllers\Admin\MeterReadingController;
use App\Http\Controllers\Admin\ArrearController;
use App\Http\Controllers\Admin\BoardingRuleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Resource Routes with Permission Middleware ──
    $resources = [
        'properties'         => ['module' => 'properties', 'controller' => PropertyController::class],
        'buildings'          => ['module' => 'buildings', 'controller' => BuildingController::class],
        'floors'             => ['module' => 'floors', 'controller' => FloorController::class],
        'room-types'         => ['module' => 'room types', 'controller' => RoomTypeController::class],
        'facilities'         => ['module' => 'facilities', 'controller' => FacilityController::class],
        'rooms'              => ['module' => 'rooms', 'controller' => RoomController::class],
        'prospective-tenants'=> ['module' => 'prospective tenants', 'controller' => ProspectiveTenantController::class],
        'reservations'       => ['module' => 'reservations', 'controller' => ReservationController::class],
        'tenants'            => ['module' => 'tenants', 'controller' => TenantController::class],
        'tenant-documents'   => ['module' => 'tenant documents', 'controller' => TenantDocumentController::class],
        'rental-contracts'   => ['module' => 'contracts', 'controller' => RentalContractController::class],
        'check-ins'          => ['module' => 'check-ins', 'controller' => CheckInController::class],
        'check-outs'         => ['module' => 'check-outs', 'controller' => CheckOutController::class],
        'meter-readings'     => ['module' => 'meter readings', 'controller' => MeterReadingController::class],
        'bills'              => ['module' => 'bills', 'controller' => BillController::class],
        'payments'           => ['module' => 'payments', 'controller' => PaymentController::class],
        'deposits'           => ['module' => 'deposits', 'controller' => DepositController::class],
        'expenses'           => ['module' => 'expenses', 'controller' => ExpenseController::class],
        'maintenance-requests'=> ['module' => 'maintenance', 'controller' => MaintenanceRequestController::class],
        'announcements'      => ['module' => 'announcements', 'controller' => AnnouncementController::class],
        'boarding-rules'     => ['module' => 'boarding rules', 'controller' => BoardingRuleController::class],
        'inventories'        => ['module' => 'inventories', 'controller' => InventoryController::class],
        'users'              => ['module' => 'users', 'controller' => UserController::class],
        'roles'              => ['module' => 'roles', 'controller' => RoleController::class],
    ];

    // Refund route (added before foreach because it uses the same controller prefix pattern)
    Route::post('/deposits/{id}/refund', [DepositController::class, 'refund'])
        ->middleware('permission:refund deposits')
        ->name('deposits.refund');

    Route::get('/arrears', [ArrearController::class, 'index'])
        ->middleware('permission:view bills')
        ->name('arrears.index');

    Route::prefix('contract-extensions')->name('contract-extensions.')->controller(ContractExtensionController::class)->group(function () {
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

    Route::prefix('room-transfers')->name('room-transfers.')->controller(RoomTransferController::class)->group(function () {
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
        Route::name("{$uri}.")->prefix($uri)->controller($cfg['controller'])->group(function () use ($m) {
            Route::get('/', 'index')->middleware("permission:view {$m}")->name('index');
            Route::get('/create', 'create')->middleware("permission:create {$m}")->name('create');
            Route::post('/', 'store')->middleware("permission:create {$m}")->name('store');
            Route::get('/{id}', 'show')->middleware("permission:view {$m}")->name('show');
            Route::get('/{id}/edit', 'edit')->middleware("permission:edit {$m}")->name('edit');
            Route::put('/{id}', 'update')->middleware("permission:edit {$m}")->name('update');
            Route::delete('/{id}', 'destroy')->middleware("permission:delete {$m}")->name('destroy');
        });
    }

    // Settings
    Route::resource('expense-categories', ExpenseCategoryController::class)->parameters(['expense-categories' => 'id']);
    Route::resource('payment-methods', PaymentMethodController::class)->parameters(['payment-methods' => 'id']);

    // Reports
    Route::get('/reports/occupancy', [ReportController::class, 'occupancy'])->middleware('permission:view reports')->name('reports.occupancy');
    Route::get('/reports/financial', [ReportController::class, 'financial'])->middleware('permission:view reports')->name('reports.financial');
    Route::get('/reports/tenants', [ReportController::class, 'tenants'])->middleware('permission:view reports')->name('reports.tenants');
    Route::get('/reports/maintenance', [ReportController::class, 'maintenance'])->middleware('permission:view reports')->name('reports.maintenance');
    Route::get('/reports/payments', [ReportController::class, 'payments'])->middleware('permission:view reports')->name('reports.payments');
    Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->middleware('permission:view reports')->name('reports.profit-loss');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->middleware('permission:view reports')->name('reports.inventory');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->middleware('permission:export reports')->name('reports.export.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware('permission:export reports')->name('reports.export.pdf');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('permission:view notifications')->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->middleware('permission:view notifications')->name('notifications.mark-as-read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->middleware('permission:view notifications')->name('notifications.mark-all-as-read');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->middleware('permission:view notifications')->name('notifications.latest');

    Route::get('/settings/{group}', [SettingController::class, 'edit'])->middleware('permission:edit settings')->name('settings.edit');
    Route::put('/settings/{group}', [SettingController::class, 'update'])->middleware('permission:edit settings')->name('settings.update');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:view activity logs')->name('activity-logs.index');
    Route::delete('/activity-logs/{id}', [ActivityLogController::class, 'destroy'])->middleware('permission:delete activity logs')->name('activity-logs.destroy');

    // API-style routes for dynamic selects
    Route::get('/api/buildings/by-property/{propertyId}', function (App\Services\BuildingService $buildingService, int $propertyId) {
        return response()->json($buildingService->getByProperty($propertyId));
    })->name('api.buildings.by-property');

    Route::get('/api/floors/by-building/{buildingId}', function (App\Services\FloorService $floorService, int $buildingId) {
        return response()->json($floorService->getByBuilding($buildingId));
    })->name('api.floors.by-building');
});

require __DIR__.'/auth.php';
