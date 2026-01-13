<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, update any NULL values to default coordinates (0, 0)
        DB::table('hotels')
            ->whereNull('latitude')
            ->orWhereNull('longitude')
            ->update([
                'latitude' => DB::raw('COALESCE(latitude, 0)'),
                'longitude' => DB::raw('COALESCE(longitude, 0)')
            ]);

        // Now make the columns NOT NULL
        Schema::table('hotels', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable(false)->change();
            $table->decimal('longitude', 11, 8)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable()->change();
            $table->decimal('longitude', 11, 8)->nullable()->change();
        });
    }
};
