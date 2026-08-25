<?php

namespace App\Enums;

enum HistoricalMoveInDatePrecision: string
{
    case Actual = 'actual';
    case Estimated = 'estimated';
    case Unknown = 'unknown';
}
