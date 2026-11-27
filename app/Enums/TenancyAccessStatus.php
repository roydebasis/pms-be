<?php

namespace App\Enums;

enum TenancyAccessStatus: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case WINDOW = 'window';
    case READ_ONLY = 'read_only';
    case ENDED = 'ended';
    case REVOKED = 'revoked';
}
