<?php

namespace App\Enums;

enum ReminderMilestone: string
{
    case PreDue7 = 'pre_due_7';
    case PreDue3 = 'pre_due_3';
    case PreDue1 = 'pre_due_1';
    case DueToday = 'due_today';
    case Overdue1 = 'overdue_1';

    public static function fromDaysUntilDue(int $days): ?self
    {
        return match ($days) {
            7 => self::PreDue7,
            3 => self::PreDue3,
            1 => self::PreDue1,
            0 => self::DueToday,
            -1 => self::Overdue1,
            default => null,
        };
    }
}
