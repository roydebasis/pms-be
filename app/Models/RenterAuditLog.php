<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenterAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'event_type', 'actor_type', 'actor_id', 'organization_id', 'tenant_id',
        'organization_renter_id', 'lease_id', 'renter_invitation_id', 'meta',
        'ip', 'user_agent', 'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];
}
