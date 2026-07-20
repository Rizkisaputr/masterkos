<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Occupied = 'occupied';
    case WillBeAvailable = 'will_be_available';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';
}
