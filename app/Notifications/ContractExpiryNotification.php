<?php

namespace App\Notifications;

use App\Models\RentalContract;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContractExpiryNotification extends Notification
{
    use Queueable;

    public function __construct(private RentalContract $contract) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $daysLeft = now()->diffInDays($this->contract->end_date, false);

        return [
            'company_id' => $this->contract->property->company_id,
            'category' => 'contract_expiry',
            'title' => $daysLeft > 0 ? 'Kontrak Akan Berakhir' : 'Kontrak Sudah Berakhir',
            'message' => $daysLeft > 0
                ? "Kontrak {$this->contract->contract_number} ({$this->contract->tenant?->name}) akan berakhir dalam {$daysLeft} hari"
                : "Kontrak {$this->contract->contract_number} ({$this->contract->tenant?->name}) sudah berakhir",
            'contract_id' => $this->contract->id,
            'contract_number' => $this->contract->contract_number,
            'tenant_name' => $this->contract->tenant?->name,
            'end_date' => $this->contract->end_date->toDateString(),
            'url' => route('rental-contracts.show', $this->contract->id),
        ];
    }
}
