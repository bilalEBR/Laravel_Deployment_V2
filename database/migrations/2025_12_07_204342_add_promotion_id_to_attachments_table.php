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
        Schema::table('attachments', function (Blueprint $table) {
            $table->unsignedBigInteger('promotion_id')->nullable()->after('user_id');
            $table->foreign('promotion_id')
                  ->references('promotion_id')
                  ->on('promotions')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->dropForeign(['promotion_id']);
            
            // Then drop the column
            $table->dropColumn('promotion_id');
        });
    }
};
