<?php

namespace App\Enums;

enum ContractStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Expiring = 'expiring';
    case Extended = 'extended';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
