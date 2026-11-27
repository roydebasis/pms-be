<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\RenterInvitationType;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\RenterInvitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenterInvitation extends Model
{
    /** @use HasFactory<RenterInvitationFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'organization_renter_id', 'email', 'email_normalized',
        'invitation_token_hash', 'invitation_type', 'status', 'expires_at',
        'accepted_at', 'invited_by_user_id', 'context',
    ];

    protected $hidden = ['invitation_token_hash'];

    protected $casts = [
        'invitation_type' => RenterInvitationType::class,
        'status' => InvitationStatus::class,
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'context' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $invitation): void {
            $invitation->email_normalized = mb_strtolower(trim($invitation->email));
        });
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(OrganizationRenter::class, 'organization_renter_id');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function isPending(): bool
    {
        return $this->status === InvitationStatus::PENDING && $this->expires_at->isFuture();
    }

    public static function findPendingByToken(string $token): ?self
    {
        return static::where('invitation_token_hash', hash('sha256', $token))
            ->where('status', InvitationStatus::PENDING)
            ->where('expires_at', '>', now())
            ->first();
    }
}
