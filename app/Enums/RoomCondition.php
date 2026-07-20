<?php

namespace App\Enums;

enum RoomCondition: string
{
    case Good = 'good';
    case MinorDamage = 'minor_damage';
    case MajorDamage = 'major_damage';
    case Renovation = 'renovation';
}
