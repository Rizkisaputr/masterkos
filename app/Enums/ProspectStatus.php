<?php

namespace App\Enums;

enum ProspectStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Survey = 'survey';
    case Reserved = 'reserved';
    case Converted = 'converted';
    case Cancelled = 'cancelled';
    case Inactive = 'inactive';
}
