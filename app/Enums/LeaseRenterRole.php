<?php

namespace App\Enums;

enum LeaseRenterRole: string
{
    case PRIMARY = 'primary';
    case CO_TENANT = 'co_tenant';
    case GUARANTOR = 'guarantor';
    case OTHER = 'other';
}
