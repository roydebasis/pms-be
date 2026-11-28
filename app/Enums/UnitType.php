<?php

namespace App\Enums;

enum UnitType: string
{
    case FLAT = 'flat';
    case SHOP = 'shop';
    case OFFICE = 'office';
    case OTHER = 'other';
}
