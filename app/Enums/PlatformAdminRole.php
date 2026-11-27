<?php

namespace App\Enums;

enum PlatformAdminRole: string
{
    case ADMIN = 'admin';
    case LEAD = 'lead';
    case AGENT = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Platform admin',
            self::LEAD => 'Platform lead',
            self::AGENT => 'Support agent',
        };
    }
}
