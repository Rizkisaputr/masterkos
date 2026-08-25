<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\CompanyStatus;
use App\Enums\PortalAccessStatus;
use App\Enums\ReminderEventStatus;
use App\Enums\ReminderMilestone;
use App\Models\Bill;
use App\Models\BillReminderEvent;
use App\Models\Company;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantBillReminderService
{
    public function __construct(private readonly EffectiveFeatureService $features) {}

    /** @return array{sent: int, duplicate: int, skipped: int} */
    public function generateForCompany(Company $company, ?CarbonImmutable $businessDate = null): array
    {
        $result = ['sent' => 0, 'duplicate' => 0, 'skipped' => 0];

        if ($company->status !== CompanyStatus::Active
            || ! $this->features->getEnabledFeaturesFor($company)->contains('tenant_portal')) {
            return $result;
        }

        $timezone = $company->timezone ?: 'Asia/Jakarta';
        $businessDate ??= CarbonImmutable::now($timezone)->startOfDay();

        Bill::query()
            ->whereHas('property', fn ($query) => $query->where('company_id', $company->id))
            ->whereIn('status', [BillStatus::Unpaid, BillStatus::Partial, BillStatus::Overdue])
            ->where('remaining_amount', '>', 0)
            ->whereNotNull('due_date')
            ->with(['tenant.user'])
            ->each(function (Bill $bill) use ($company, $businessDate, $timezone, &$result) {
                $tenant = $bill->tenant;
                $user = $tenant?->user;
                if (! $tenant || $tenant->company_id !== $company->id
                    || $tenant->portal_access_status !== PortalAccessStatus::Active
                    || ! $user || ! $user->is_active) {
                    $result['skipped']++;
                    return;
                }

                $dueDate = CarbonImmutable::createFromFormat('Y-m-d', $bill->due_date->toDateString(), $timezone)->startOfDay();
                $businessDay = CarbonImmutable::createFromFormat('Y-m-d', $businessDate->toDateString(), $timezone)->startOfDay();
                $daysUntilDue = (int) $businessDay->diffInDays($dueDate, false);
                $milestone = ReminderMilestone::fromDaysUntilDue($daysUntilDue);
                if (! $milestone) {
                    return;
                }

                $outcome = $this->deliver($company, $bill, $milestone, $dueDate);
                $result[$outcome]++;
            });

        return $result;
    }

    private function deliver(Company $company, Bill $bill, ReminderMilestone $milestone, CarbonImmutable $dueDate): string
    {
        $tenant = $bill->tenant;
        $user = $tenant->user;
        $key = sprintf(
            'bill-reminder:%d:%d:%d:%s:%s:database',
            $company->id, $tenant->id, $bill->id, $dueDate->toDateString(), $milestone->value
        );

        try {
            DB::transaction(function () use ($company, $tenant, $user, $bill, $dueDate, $milestone, $key) {
                $event = BillReminderEvent::create([
                    'company_id' => $company->id,
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'bill_id' => $bill->id,
                    'due_date' => $dueDate->toDateString(),
                    'milestone' => $milestone,
                    'channel' => 'database',
                    'status' => ReminderEventStatus::Pending,
                    'idempotency_key' => $key,
                    'attempt_count' => 1,
                    'last_attempt_at' => now(),
                ]);

                $notificationId = (string) Str::uuid();
                DB::table('notifications')->insert([
                    'id' => $notificationId,
                    'type' => 'tenant_bill_reminder',
                    'notifiable_type' => $user->getMorphClass(),
                    'notifiable_id' => $user->getKey(),
                    'data' => json_encode($this->payload($event, $bill, $milestone, $key), JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $event->update([
                    'status' => ReminderEventStatus::Sent,
                    'notification_id' => $notificationId,
                    'sent_at' => now(),
                ]);
            }, 3);
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                return 'duplicate';
            }
            throw $exception;
        }

        return 'sent';
    }

    private function payload(BillReminderEvent $event, Bill $bill, ReminderMilestone $milestone, string $key): array
    {
        $title = match ($milestone) {
            ReminderMilestone::PreDue7 => 'Tagihan jatuh tempo 7 hari lagi',
            ReminderMilestone::PreDue3 => 'Tagihan jatuh tempo 3 hari lagi',
            ReminderMilestone::PreDue1 => 'Tagihan jatuh tempo besok',
            ReminderMilestone::DueToday => 'Tagihan jatuh tempo hari ini',
            ReminderMilestone::Overdue1 => 'Tagihan telah melewati jatuh tempo',
        };
        $sentence = match ($milestone) {
            ReminderMilestone::PreDue7 => 'Tagihan Anda akan jatuh tempo 7 hari lagi.',
            ReminderMilestone::PreDue3 => 'Tagihan Anda akan jatuh tempo 3 hari lagi.',
            ReminderMilestone::PreDue1 => 'Tagihan Anda jatuh tempo besok.',
            ReminderMilestone::DueToday => 'Tagihan Anda jatuh tempo hari ini.',
            ReminderMilestone::Overdue1 => 'Tagihan Anda telah melewati jatuh tempo.',
        };
        $amount = 'Rp'.number_format((float) $bill->remaining_amount, 0, ',', '.');
        $date = CarbonImmutable::parse($bill->due_date)->locale('id')->translatedFormat('j F Y');

        return [
            'company_id' => $event->company_id,
            'tenant_id' => $event->tenant_id,
            'category' => 'billing_reminder',
            'milestone' => $milestone->value,
            'bill_id' => $bill->id,
            'bill_number' => $bill->bill_number,
            'due_date' => $bill->due_date->toDateString(),
            'remaining_amount' => (string) $bill->remaining_amount,
            'title' => $title,
            'message' => "{$sentence} {$amount} • Jatuh tempo {$date}",
            'portal_url' => route('tenant-portal.bills.show', $bill->id, false),
            'reminder_event_id' => $event->id,
            'idempotency_key' => $key,
        ];
    }
}
