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
        Schema::create('hotels', function (Blueprint $table) {
            $table->id('hotel_id');
            $table->jsonb('hotel_name');
            $table->decimal('star_level');
            $table->string('contact_number', 15)->unique()->nullable();
            $table->string('email', 50)->unique()->nullable();
            $table->string('website_url', 70)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->string('hotel_addressline1')->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities','city_id')->onDelete('set null');
            $table->jsonb('hotel_description');
            $table->boolean('hotel_status')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotels');
    }
};
