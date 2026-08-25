<?php

namespace App\Notifications;

use App\Models\Bill;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BillReminderNotification extends Notification
{
    use Queueable;

    public function __construct(private Bill $bill) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $daysLeft = now()->diffInDays($this->bill->due_date, false);

        return [
            'company_id' => $this->bill->property->company_id,
            'category' => 'bill_reminder',
            'title' => 'Tagihan Jatuh Tempo',
            'message' => $daysLeft > 0
                ? "Tagihan {$this->bill->bill_number} akan jatuh tempo dalam {$daysLeft} hari"
                : "Tagihan {$this->bill->bill_number} sudah jatuh tempo",
            'bill_id' => $this->bill->id,
            'bill_number' => $this->bill->bill_number,
            'amount' => (float) $this->bill->total_amount,
            'due_date' => $this->bill->due_date->toDateString(),
            'url' => route('bills.show', $this->bill->id),
        ];
    }
}
