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
        Schema::create('staff', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')
                ->nullable()
                ->unique()
                ->constrained('stores', 'store_id');

            $table->foreignId('role_id')
                ->nullable()
                ->unique()
                ->constrained('roles', 'role_id');

            $table->foreignId('contact_id')
                ->nullable()
                ->unique()
                ->constrained('contact_info', 'contact_id');

            $table->string('staff_name');
            $table->decimal('pay_rate', 10, 2); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
