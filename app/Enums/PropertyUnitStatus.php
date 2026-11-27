<?php

namespace App\Enums;

enum PropertyUnitStatus: string
{
    case VACANT = 'vacant';
    case OCCUPIED = 'occupied';
    case UNDER_MAINTENANCE = 'under_maintenance';
    case LISTED = 'listed';

    public function label(): string
    {
        return match ($this) {
            self::VACANT => 'Vacant',
            self::OCCUPIED => 'Occupied',
            self::UNDER_MAINTENANCE => 'Under Maintenance',
            self::LISTED => 'Listed'
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::VACANT => 'yellow',
            self::OCCUPIED => 'green',
            self::UNDER_MAINTENANCE => 'orange',
            self::LISTED => 'gray'
        };
    }
}
