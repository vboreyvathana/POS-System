<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A shareholder account (read-only login, decision D-1).
 */
class Shareholders extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'shareholders';

    protected $fillable = ['full_name', 'password_hash', 'contact_id'];

    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ContactInfo::class, 'contact_id');
    }

    public function ownerships(): HasMany
    {
        return $this->hasMany(OwnerShareholders::class, 'shareholder_id');
    }
}
