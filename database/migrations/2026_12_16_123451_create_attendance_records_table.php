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
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->string('attendance_id');

            $table->foreignId('staff_id')
                ->nullable()
                ->unique()
                ->constrained('staff', 'staff_id');
                
            $table->foreignId('store_id')
                ->nullable()
                ->unique()
                ->constrained('stores', 'store_id');
                

            $table->timestamp('clock_in');
            $table->timestamp('clock_out');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
