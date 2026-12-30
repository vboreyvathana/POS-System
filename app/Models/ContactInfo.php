<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Phone and email for every kind of person. Email is unique across the whole system.
 */
class ContactInfo extends Model
{
    protected $table = 'contact_infos';

    protected $fillable = ['phone_number', 'email'];
}
