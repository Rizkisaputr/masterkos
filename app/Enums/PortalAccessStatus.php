<?php

namespace App\Enums;

enum PortalAccessStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Deactivated = 'deactivated';
}
