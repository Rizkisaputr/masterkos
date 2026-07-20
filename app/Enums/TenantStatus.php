<?php

namespace App\Enums;

enum TenantStatus: string
{
    case Incoming = 'incoming';
    case Active = 'active';
    case WillLeave = 'will_leave';
    case CheckedOut = 'checked_out';
    case Blocked = 'blocked';
    case Inactive = 'inactive';
}
