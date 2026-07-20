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
        'rental-contracts'   => ['module' => 'contracts', 'controller' => RentalContractController::class],
        'check-ins'          => ['module' => 'check-ins', 'controller' => CheckInController::class],
        'check-outs'         => ['module' => 'check-outs', 'controller' => CheckOutController::class],
        'bills'              => ['module' => 'bills', 'controller' => BillController::class],
        'payments'           => ['module' => 'payments', 'controller' => PaymentController::class],
        'deposits'           => ['module' => 'deposits', 'controller' => DepositController::class],
        'expenses'           => ['module' => 'expenses', 'controller' => ExpenseController::class],
        'maintenance-requests'=> ['module' => 'maintenance', 'controller' => MaintenanceRequestController::class],
        'announcements'      => ['module' => 'announcements', 'controller' => AnnouncementController::class],
        'inventories'        => ['module' => 'inventories', 'controller' => InventoryController::class],
        'users'              => ['module' => 'users', 'controller' => UserController::class],
        'roles'              => ['module' => 'roles', 'controller' => RoleController::class],
    ];

    // Refund route (added before foreach because it uses the same controller prefix pattern)
    Route::post('/deposits/{id}/refund', [DepositController::class, 'refund'])
        ->middleware('permission:refund deposits')
        ->name('deposits.refund');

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
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->middleware('permission:export reports')->name('reports.export.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware('permission:export reports')->name('reports.export.pdf');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');

    // API-style routes for dynamic selects
    Route::get('/api/buildings/by-property/{propertyId}', function (App\Services\BuildingService $buildingService, int $propertyId) {
        return response()->json($buildingService->getByProperty($propertyId));
    })->name('api.buildings.by-property');

    Route::get('/api/floors/by-building/{buildingId}', function (App\Services\FloorService $floorService, int $buildingId) {
        return response()->json($floorService->getByBuilding($buildingId));
    })->name('api.floors.by-building');
});

require __DIR__.'/auth.php';
