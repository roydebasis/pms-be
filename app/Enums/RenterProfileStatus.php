<?php

namespace App\Enums;

enum RenterProfileStatus: string
{
    case UNLINKED = 'unlinked';
    case LINKED = 'linked';
    case INACTIVE = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::UNLINKED => 'Unlinked',
            self::LINKED => 'Linked',
            self::INACTIVE => 'Inactive',
        };
    }
}
