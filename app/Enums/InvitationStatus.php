<?php

namespace App\Enums;

enum InvitationStatus: string
{
    case NOT_INVITED = 'not_invited';
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case DECLINED = 'declined';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled';
}
