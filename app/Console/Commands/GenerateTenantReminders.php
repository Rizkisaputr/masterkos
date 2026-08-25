<?php

namespace App\Console\Commands;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Services\TenantBillReminderService;
use Illuminate\Console\Command;

class GenerateTenantReminders extends Command
{
    protected $signature = 'tenant-reminders:generate';
    protected $description = 'Generate idempotent in-app bill reminders for tenant portal users';

    public function handle(TenantBillReminderService $reminders): int
    {
        $totals = ['sent' => 0, 'duplicate' => 0, 'skipped' => 0];

        Company::query()->where('status', CompanyStatus::Active)->each(function (Company $company) use ($reminders, &$totals) {
            $result = $reminders->generateForCompany($company);
            foreach ($totals as $key => $value) {
                $totals[$key] += $result[$key];
            }
        });

        $this->info("Tenant reminders: {$totals['sent']} sent, {$totals['duplicate']} duplicate, {$totals['skipped']} skipped.");

        return self::SUCCESS;
    }
}
