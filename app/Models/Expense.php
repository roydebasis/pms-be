<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @use HasFactory<ExpenseFactory>
 */
class Expense extends Model
{
    use BelongsToOrganization, HasFactory;

    public const CATEGORIES = ['maintenance', 'utilities', 'repairs', 'other'];

    protected $fillable = [
        'organization_id', 'property_id', 'category', 'amount',
        'spent_at', 'vendor', 'note', 'receipt_path',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'spent_at' => 'date',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
