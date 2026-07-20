<?php

namespace App\Enums;

enum LateFeeType: string
{
    case None = 'none';
    case Fixed = 'fixed';
    case Daily = 'daily';
    case Percentage = 'percentage';
}
