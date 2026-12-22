<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * ROOT: platform administrator account.
 */
class SuperAdmin extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'super_admins';

    protected $fillable = ['full_name', 'password_hash', 'platform_role_id', 'contact_id'];

    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ContactInfo::class, 'contact_id');
    }
}
