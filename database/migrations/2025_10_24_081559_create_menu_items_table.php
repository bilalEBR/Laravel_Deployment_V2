<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id('item_id');

            $table->foreignId('category_id')
                  ->constrained('menu_categories', 'category_id')
                  ->onDelete('cascade');

            $table->foreignId('unit_id')
                  ->constrained('unit_of_measurements', 'unit_id');

            $table->json('item_name');
            $table->decimal('unit_price');
            $table->json('item_description')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('item_status')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
