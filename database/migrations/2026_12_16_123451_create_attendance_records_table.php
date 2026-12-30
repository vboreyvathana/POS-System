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
                ->constrained('staff');
                
            $table->foreignId('store_id')
                ->nullable()
                ->constrained('stores');
                

            $table->timestamp('clock_in');
            $table->timestamp('clock_out')->nullable(); // null = still clocked in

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
