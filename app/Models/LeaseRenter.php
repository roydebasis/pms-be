<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\TenancyAccessStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\LeaseRenterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaseRenter extends Model
{
    /** @use HasFactory<LeaseRenterFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'lease_id', 'organization_renter_id', 'tenant_id', 'renter_role',
        'invitation_status', 'tenancy_access_status', 'effective_from',
        'effective_to', 'started_at', 'ended_at', 'revoked_at',
    ];

    protected $casts = [
        'renter_role' => LeaseRenterRole::class,
        'invitation_status' => InvitationStatus::class,
        'tenancy_access_status' => TenancyAccessStatus::class,
        'effective_from' => 'date',
        'effective_to' => 'date',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(OrganizationRenter::class, 'organization_renter_id');
    }
}
