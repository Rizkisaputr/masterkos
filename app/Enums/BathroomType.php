<?php

namespace App\Enums;

enum BathroomType: string
{
    case Private = 'private';
    case Shared = 'shared';
    case None = 'none';
}
