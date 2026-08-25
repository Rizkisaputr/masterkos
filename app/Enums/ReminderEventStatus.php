<?php

namespace App\Enums;

enum ReminderEventStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Skipped = 'skipped';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
