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
        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->foreignId('hotel_id')->nullable()->constrained('hotels','hotel_id')->onDelete('cascade');
            $table->foreignId('role_id')->nullable()->constrained('roles','role_id')->onDelete('cascade');
            $table->string('user_name')->unique();
            $table->string('password');
            $table->jsonb('profile_name');
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->integer('phone_number')->nullable();
            $table->string('profile_picture_url')->nullable();
            $table->string('lang', 5)->default('en');
            $table->timestamp('last_login')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->smallInteger('login_attempts')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->dateTime('locked_until')->nullable();
            $table->smallInteger('status')->default(1);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
