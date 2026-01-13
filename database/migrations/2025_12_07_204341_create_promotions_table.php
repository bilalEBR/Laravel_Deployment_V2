<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            // Primary key
            $table->id('promotion_id');

            // Multilingual JSON fields
            $table->json('promotion_name');
            $table->json('item_name')->nullable();           // ← new field from your model
            $table->json('description')->nullable();
            $table->json('discount_type')->nullable();                  // stored as JSON array (multilingual)

            // Relationships
            $table->foreignId('hotel_id')
                  ->constrained('hotels', 'hotel_id')
                  ->onDelete('cascade');

            $table->foreignId('item_id')
                  ->nullable()
                  ->constrained('menu_items', 'item_id')
                  ->onDelete('cascade');

            // Price & discount
            $table->decimal('previous_price', 12, 2)->nullable();
            $table->decimal('discount_value', 10, 2)->nullable();

            // Usage limit
            $table->integer('usage_limit_total')->nullable();

            // Date & time range
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            // Status
            $table->boolean('is_active')->default(true);

            // Timestamps
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};