<?php

namespace App\Models;

use App\Enums\ReminderEventStatus;
use App\Enums\ReminderMilestone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillReminderEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'tenant_id', 'user_id', 'bill_id', 'due_date', 'milestone',
        'channel', 'status', 'idempotency_key', 'notification_id', 'attempt_count',
        'last_attempt_at', 'sent_at', 'failure_reason',
    ];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
        'milestone' => ReminderMilestone::class,
        'status' => ReminderEventStatus::class,
        'attempt_count' => 'integer',
        'last_attempt_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function company() { return $this->belongsTo(Company::class); }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function bill() { return $this->belongsTo(Bill::class); }
}
