<?php

namespace App\Enums;

enum TargetType: string
{
    case All = 'all';
    case Property = 'property';
    case Building = 'building';
    case Floor = 'floor';
    case Room = 'room';
    case Tenant = 'tenant';
}
