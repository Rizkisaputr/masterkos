<?php

namespace App\Enums;

enum CompanyMembershipType: string
{
    case Customer = 'customer';
    case Operator = 'operator';
}
