<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationRequestLog extends Model
{
    const UPDATED_AT = null; // history rows are never edited

    protected $fillable = ['registration_request_id', 'action', 'note', 'super_admin_id'];

    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class);
    }
}
