<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Models\RentalContract;
use App\Models\User;
use App\Notifications\BillReminderNotification;
use App\Notifications\ContractExpiryNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateNotifications extends Command
{
    protected $signature = 'notifications:generate';
    protected $description = 'Generate scheduled notifications (bill reminders, contract expiry)';

    public function handle()
    {
        $admins = User::role(['superadmin', 'owner', 'admin'])->where('is_active', true)->get();

        // Bill reminders — due within 7 days or overdue
        $bills = Bill::whereIn('status', ['unpaid', 'partial'])
            ->where('due_date', '<=', Carbon::now()->addDays(7))
            ->get();

        $billCount = 0;
        foreach ($bills as $bill) {
            foreach ($admins as $admin) {
                $admin->notify(new BillReminderNotification($bill));
                $billCount++;
            }
        }

        // Contract expiry — ending within 14 days or already expired
        $contracts = RentalContract::whereIn('status', ['active', 'expiring'])
            ->where('end_date', '<=', Carbon::now()->addDays(14))
            ->get();

        $contractCount = 0;
        foreach ($contracts as $contract) {
            foreach ($admins as $admin) {
                $admin->notify(new ContractExpiryNotification($contract));
                $contractCount++;
            }
        }

        $this->info("Generated {$billCount} bill reminders and {$contractCount} contract expiry notifications.");
    }
}
