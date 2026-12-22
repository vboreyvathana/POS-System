<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who owns what % of which business.
 */
class OwnerShareholders extends Model
{
    protected $table = 'owner_shareholders';

    protected $fillable = [
        'owner_id', 'shareholder_id', 'ownership_percentage', 'ownership_start_at', 'ownership_status',
    ];

    protected function casts(): array
    {
        return [
            'ownership_percentage' => 'decimal:2',
            'ownership_start_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusinessOwners::class, 'owner_id');
    }

    public function shareholder(): BelongsTo
    {
        return $this->belongsTo(Shareholders::class, 'shareholder_id');
    }
}
