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
        // One row = one business (assumption A-1). Created when ROOT approves a registration request.
        Schema::create('business_owners', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('password_hash');

            $table->foreignId('created_by_root_id')
                ->nullable()
                ->unique()
                ->constrained('super_admins', 'super_admin_id');
            $table->foreignId('contact_id')
                ->nullable()
                ->unique()
                ->constrained('contact_infos');

            // SG-2: business name and status
            $table->string('business_name');
            $table->string('status')->default('active')->index(); // active | suspended | deactivated

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_owners');
    }
};
