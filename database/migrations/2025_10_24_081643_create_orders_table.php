<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{ 

    public function up(): void
    {
       Schema::create('orders', function (Blueprint $table) {
            $table->id('order_id');
            $table->foreignId('hotel_id')->constrained('hotels', 'hotel_id')->onDelete('cascade');
            $table->foreignId('item_id')->nullable()->constrained('menu_items', 'item_id')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
            $table->text('order_note')->nullable();
            $table->enum('order_source', ['room', 'table','online'])->comment('Where the order originated from');
            $table->string('number')->nullable();
            $table->string('order_type');
            $table->string('order_status');
            $table->string('payment_method');
            $table->string('payment_status');
            $table->decimal('quantity');
            $table->decimal('subtotal_amount');
            $table->decimal('grand_amount');
            $table->string('chapa_tx_ref')->nullable();
            $table->text('receipt_url')->nullable();
            $table->timestamps();
        });
    } 
    
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
