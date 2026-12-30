<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('super_admins', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('password_hash');

            $table->foreignId('platform_role_id')   
                ->nullable()
                ->unique()
                ->constrained('platform_roles', 'platform_role_id');
            $table->foreignId('contact_id')
                ->nullable()
                ->unique()
                ->constrained('contact_info', 'contact_id');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('super_admins');
    }
};
