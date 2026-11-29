<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'lease_id', 'organization_renter_id', 'property_id',
        'category', 'name', 'path', 'uploaded_by_user_id',
    ];

    /**
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return array_keys((array) config('documents.types', []));
    }

    public function visibility(): string
    {
        /** @var array{visibility?: string} $type */
        $type = (array) config('documents.types.'.$this->category, []);

        return $type['visibility'] ?? 'staff_only';
    }

    public function isVisibleToRenter(): bool
    {
        return $this->visibility() === 'shared';
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function organizationRenter(): BelongsTo
    {
        return $this->belongsTo(OrganizationRenter::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'visibility' => $this->visibility(),
            'name' => $this->name,
            'lease_id' => $this->lease_id,
            'organization_renter_id' => $this->organization_renter_id,
            'property_id' => $this->property_id,
            'uploaded_at' => $this->created_at?->toISOString(),
        ];
    }
}
