<?php

namespace App\Console\Commands;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\RentalContract;
use App\Models\User;
use App\Notifications\ContractExpiryNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateNotifications extends Command
{
    protected $signature = 'notifications:generate';
    protected $description = 'Generate legacy admin contract expiry notifications';

    public function handle(): int
    {
        $contractCount = 0;

        Company::query()->where('status', CompanyStatus::Active)->each(function (Company $company) use (&$contractCount) {
            $admins = User::query()->where('is_active', true)->whereHas('companies', fn ($query) => $query
                ->where('companies.id', $company->id)->where('company_users.status', 'active'))->get();

            RentalContract::query()->whereHas('property', fn ($query) => $query->where('company_id', $company->id))
                ->whereIn('status', ['active', 'expiring'])->where('end_date', '<=', Carbon::now()->addDays(14))
                ->each(function (RentalContract $contract) use ($admins, &$contractCount) {
                    foreach ($admins as $admin) { $admin->notify(new ContractExpiryNotification($contract)); $contractCount++; }
                });
        });

        $this->info("Generated {$contractCount} contract expiry notifications.");
        return self::SUCCESS;
    }
}
