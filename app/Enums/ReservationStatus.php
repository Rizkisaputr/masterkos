<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case WaitingPayment = 'waiting_payment';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
}
