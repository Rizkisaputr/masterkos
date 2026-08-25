<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\Bill;
use App\Models\Building;
use App\Models\CheckIn;
use App\Models\CheckOut;
use App\Models\ContractExtension;
use App\Models\Deposit;
use App\Models\Expense;
use App\Models\Facility;
use App\Models\Floor;
use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\ProspectiveTenant;
use App\Models\RentalContract;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomTransfer;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantDocument;
use App\Models\User;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Observers\BaseModelObserver;
use App\Services\CompanyContext;
use App\Services\TenantPortalContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CompanyContext::class);
        $this->app->scoped(TenantPortalContext::class);
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Gate::before(function (User $user): ?bool {
            return $user->isPlatformSuperAdmin() ? true : null;
        });

        $models = [
            Announcement::class, Bill::class, Building::class, CheckIn::class,
            CheckOut::class, ContractExtension::class, Deposit::class,
            Expense::class, Facility::class, Floor::class, Inventory::class,
            MaintenanceRequest::class, Payment::class, Property::class,
            ProspectiveTenant::class, RentalContract::class, Reservation::class,
            Room::class, RoomTransfer::class, RoomType::class, Tenant::class,
            TenantDocument::class,
            Setting::class,
            CompanyFeatureOverride::class, CompanyPlanAssignment::class, CompanyUser::class,
        ];

        foreach ($models as $model) {
            $model::observe(BaseModelObserver::class);
        }
    }
}
