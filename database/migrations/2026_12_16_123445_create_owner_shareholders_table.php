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
        // Links a business (owner) to a shareholder with a percentage.
        // A shareholder can hold shares in several businesses (SG-4).
        Schema::create('owner_shareholders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_id')
                ->nullable()
                ->unique()
                ->constrained('business_owners', 'owner_id');

            $table->foreignId('shareholder_id')
                ->nullable()
                ->unique()
                ->constrained('shareholders', 'shareholder_id');
            
            $table->decimal('ownership_percentage', 5, 2);   // 0.01 - 100.00
            $table->timestamp('ownership_start_at');
            $table->string('ownership_status')->default('active'); // active | ended
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('owner_shareholders');
    }
};
