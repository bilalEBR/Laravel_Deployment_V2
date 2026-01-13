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
        Schema::create('roles', function (Blueprint $table) {
            $table->id('role_id');
            $table->string('role_name')->unique();  // e.g., 'super_admin'
            $table->string('display_name');  // ← ADD: Human-readable, e.g., 'Super Admin'
            $table->text('role_description')->nullable();  // ← CHANGED: text for longer desc
            $table->integer('level')->default(0);  // ← ADD: Hierarchy (5=Super Admin, 0=Guest)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};