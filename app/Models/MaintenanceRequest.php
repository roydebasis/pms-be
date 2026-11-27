<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceRequest extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'unit_id', 'reported_by_user_id', 'reported_by_tenant_id', 'assigned_to_user_id',
        'title', 'description', 'category', 'priority', 'status',
        'sla_due_at', 'resolved_at',
    ];

    protected $casts = [
        'sla_due_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public const SLA_HOURS = [
        'emergency' => 4,
        'high' => 24,
        'medium' => 72,
        'low' => 168,
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(MaintenanceRequestComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceRequestAttachment::class);
    }

    public function isSlaBreached(): bool
    {
        return $this->status !== 'resolved'
            && $this->sla_due_at
            && $this->sla_due_at->isPast();
    }
}
