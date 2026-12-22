<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationDocument extends Model
{
    protected $fillable = ['registration_request_id', 'original_name', 'file_path'];

    // The storage path is internal, never sent to the client
    protected $hidden = ['file_path'];
}
