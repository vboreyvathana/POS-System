<?php

namespace App\Models;

use App\Enums\BusinessStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * One business owner row = one business (assumption A-1).
 * It is a login account, so it extends Authenticatable and can get Sanctum tokens.
 */
class BusinessOwners extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'business_owners';

    protected $fillable = [
        'full_name', 'password_hash', 'created_by_root_id', 'contact_id', 'business_name', 'status',
    ];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'status' => BusinessStatus::class,
        ];
    }

    /** Laravel reads the password from this column (not "password"). */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function isActive(): bool
    {
        return $this->status === BusinessStatus::Active;
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ContactInfo::class, 'contact_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'created_by_root_id');
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Stores::class, 'owner_id');
    }

    public function ownerships(): HasMany
    {
        return $this->hasMany(OwnerShareholders::class, 'owner_id');
    }
}
