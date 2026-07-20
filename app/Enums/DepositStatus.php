<?php

namespace App\Enums;

enum DepositStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Held = 'held';
    case PartiallyRefunded = 'partially_refunded';
    case FullyRefunded = 'fully_refunded';
    case Forfeited = 'forfeited';
}
