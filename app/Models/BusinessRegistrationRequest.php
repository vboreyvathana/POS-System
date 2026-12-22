<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessRegistrationRequest extends Model
{
    protected $fillable = [
        'reference', 'business_name',
        'applicant_name', 'applicant_email', 'applicant_phone',
        'shareholders', 'stores',
        'status', 'information_request', 'decision_reason', 'reviewed_by', 'reviewed_at', 'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'shareholders' => 'array',
            'stores' => 'array',
            'status' => RegistrationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class, 'registration_request_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RegistrationRequestLog::class, 'registration_request_id')->orderBy('id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'reviewed_by');
    }

    /** The business created when this request was approved. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusinessOwners::class, 'owner_id');
    }
}
