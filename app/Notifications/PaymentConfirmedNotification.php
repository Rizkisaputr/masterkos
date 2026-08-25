<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(private Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'company_id' => $this->payment->bill->property->company_id,
            'category' => 'payment_confirmed',
            'title' => 'Pembayaran Dikonfirmasi',
            'message' => "Pembayaran {$this->payment->payment_number} sebesar Rp " . number_format($this->payment->amount, 0, ',', '.') . " telah dikonfirmasi",
            'payment_id' => $this->payment->id,
            'payment_number' => $this->payment->payment_number,
            'amount' => (float) $this->payment->amount,
            'url' => route('payments.show', $this->payment->id),
        ];
    }
}
