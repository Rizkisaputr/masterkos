<?php

namespace App\Notifications;

use App\Models\MaintenanceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MaintenanceStatusNotification extends Notification
{
    use Queueable;

    public function __construct(private MaintenanceRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $statusLabels = [
            'reported' => 'Dilaporkan',
            'scheduled' => 'Dijadwalkan',
            'in_progress' => 'Dalam Pengerjaan',
            'waiting_material' => 'Menunggu Material',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        return [
            'company_id' => $this->request->property->company_id,
            'category' => 'maintenance_status',
            'title' => 'Status Perawatan',
            'message' => "Perawatan {$this->request->request_number} berubah menjadi: " . ($statusLabels[$this->request->status->value] ?? $this->request->status->value),
            'request_id' => $this->request->id,
            'request_number' => $this->request->request_number,
            'status' => $this->request->status->value,
            'url' => route('maintenance-requests.show', $this->request->id),
        ];
    }
}
