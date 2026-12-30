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
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->string('sale_item_id')->unique();
            $table->foreignId('sale_id')
                ->nullable()
                ->unique()
                ->constrained('sales', 'sale_id');

            $table->foreignId('inventory_id')
                ->nullable()
                ->unique()
                ->constrained('inventory', 'inventory_id');

            $table->integer('quantity')->default(0);
            $table->decimal('unit_price', 10, 2)->default(0.0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
