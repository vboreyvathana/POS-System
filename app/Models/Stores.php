<?php

namespace App\Models;

use App\Enums\StoreStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stores extends Model
{
    protected $table = 'stores';

    protected $fillable = ['owner_id', 'store_name', 'location_address', 'status'];

    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusinessOwners::class, 'owner_id');
    }
}
