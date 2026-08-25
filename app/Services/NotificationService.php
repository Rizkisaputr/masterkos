<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Notifications\BillReminderNotification;
use App\Notifications\ContractExpiryNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Notifications\MaintenanceStatusNotification;
use App\Models\Bill;
use App\Models\RentalContract;
use App\Models\Payment;
use App\Models\MaintenanceRequest;
use Illuminate\Notifications\DatabaseNotification;

class NotificationService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    private function notifications(User $user)
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return $user->notifications()->where('data->company_id', $companyId);
    }

    public function getLatest(int $limit = 10): array
    {
        $user = auth()->user();
        if (!$user) return ['unread_count' => 0, 'notifications' => []];

        $notifications = $this->notifications($user)->latest()->take($limit)->get()->map(function ($n) {
            return [
                'id' => $n->id,
                'type' => class_basename($n->type),
                'data' => $n->data,
                'read_at' => $n->read_at,
                'created_at' => $n->created_at->diffForHumans(),
            ];
        });

        return [
            'unread_count' => $this->notifications($user)->whereNull('read_at')->count(),
            'notifications' => $notifications,
        ];
    }

    public function getAllPaginated(int $perPage = 20)
    {
        $user = auth()->user();
        if (!$user) return collect();

        return $this->notifications($user)->latest()->paginate($perPage);
    }

    public function markAsRead(string $id): void
    {
        $user = auth()->user();
        if (!$user) return;

        $notification = $this->notifications($user)->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        $user = auth()->user();
        if (!$user) return;

        $this->notifications($user)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function sendBillReminder(Bill $bill, User $user): void
    {
        $user->notify(new BillReminderNotification($bill));
    }

    public function sendPaymentConfirmed(Payment $payment, User $user): void
    {
        $user->notify(new PaymentConfirmedNotification($payment));
    }

    public function sendContractExpiry(RentalContract $contract, User $user): void
    {
        $user->notify(new ContractExpiryNotification($contract));
    }

    public function sendMaintenanceStatus(MaintenanceRequest $request, User $user): void
    {
        $user->notify(new MaintenanceStatusNotification($request));
    }

    public function notifyAdmins(string $method, ...$args): void
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        $admins = User::query()->where('is_active', true)->whereHas('companies', fn ($query) => $query
            ->where('companies.id', $companyId)->where('company_users.status', 'active'))->get();
        foreach ($admins as $admin) {
            $this->{$method}($args[0], $admin);
        }
    }
}
