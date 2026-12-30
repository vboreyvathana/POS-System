<?php

namespace Database\Seeders;

use App\Models\SuperAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates one ROOT account for local testing.
 * Run: php artisan db:seed --class=RootUserSeeder
 * The account has no contact_info yet, so it cannot log in by email
 * until the Authentication module and the contact_info link are ready.
 */
class RootUserSeeder extends Seeder
{
    public function run(): void
    {
        SuperAdmin::firstOrCreate(
            ['full_name' => 'Platform Root'],
            ['password_hash' => Hash::make(env('ROOT_PASSWORD', 'password'))],
        );
    }
}
