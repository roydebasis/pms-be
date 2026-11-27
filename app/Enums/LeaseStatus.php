<?php

namespace App\Enums;

enum LeaseStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case RENEWAL_PENDING = 'renewal_pending';
    case EXPIRED = 'expired';
    case TERMINATED = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::ACTIVE => 'Active',
            self::RENEWAL_PENDING => 'Renewal Pending',
            self::EXPIRED => 'Expired',
            self::TERMINATED => 'Terminated'
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'yellow',
            self::ACTIVE => 'green',
            self::RENEWAL_PENDING => 'orange',
            self::EXPIRED => 'red',
            self::TERMINATED => 'gray'
        };
    }
}
