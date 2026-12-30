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
        // A store location. Each store belongs to one business (business_owners row).
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('business_owners');
            $table->string('store_name');
            $table->string('location_address');

            $table->foreignId('owner_id')
                ->nullable()
                ->unique()
                ->constrained('business_owner', 'owner');
            // SG-2: stores are deactivated, never deleted (they have sales, staff, stock)
            $table->string('status')->default('active'); // active | inactive

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
