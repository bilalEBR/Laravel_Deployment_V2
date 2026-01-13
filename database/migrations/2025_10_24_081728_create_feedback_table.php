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
        Schema::create('feedback', function (Blueprint $table) {
            $table->id('feedback_id');
            $table->foreignId('item_id')->constrained('menu_items','item_id')->onDelete('cascade');
            $table->foreignId('hotel_id')->constrained('hotels','hotel_id')->onDelete('cascade');
            $table->string('customer_name')->nullable()->default('Unkown');
            $table->string('customer_phone')->nullable()->default('Unkown');
            $table->string('customer_email')->nullable()->default('Unkown');
            $table->text('comment');
            $table->decimal('rating');
            $table->boolean('is_annmonous')->default(true);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
