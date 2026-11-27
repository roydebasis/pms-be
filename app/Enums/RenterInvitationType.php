<?php

namespace App\Enums;

enum RenterInvitationType: string
{
    case NEW_RENTER = 'new_renter';
    case EXISTING_RENTER = 'existing_renter';
}
