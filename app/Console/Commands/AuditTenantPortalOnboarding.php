<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;

class AuditTenantPortalOnboarding extends Command
{
    protected $signature = 'tenant-portal:audit-onboarding {--company=}';

    protected $description = 'Report tenant and contract data that still needs explicit portal onboarding input';

    public function handle(): int
    {
        $companies = Company::query()
            ->when($this->option('company'), fn ($query, $id) => $query->whereKey($id))
            ->withCount([
                'tenants as tenants_without_historical_date_count' => fn ($query) => $query
                    ->where('historical_move_in_date_precision', 'unknown')
                    ->whereNull('historical_move_in_date'),
                'tenants as contracts_without_schedule_count' => fn ($query) => $query
                    ->whereHas('rentalContracts', fn ($contracts) => $contracts
                        ->whereNull('billing_anchor_date')
                        ->orWhereNull('billing_interval_months')
                        ->orWhereNull('next_due_date')),
            ])->get();

        $this->table(
            ['Company', 'Timezone', 'Riwayat masuk unknown', 'Tenant dengan kontrak unresolved'],
            $companies->map(fn (Company $company) => [
                $company->name,
                $company->timezone,
                $company->tenants_without_historical_date_count,
                $company->contracts_without_schedule_count,
            ])->all(),
        );

        return self::SUCCESS;
    }
}
