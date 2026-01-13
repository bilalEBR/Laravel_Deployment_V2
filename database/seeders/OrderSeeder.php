<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // Create 20 random orders using factory
        Order::factory(20)->create();

        // Add specific sample orders for variety
        Order::create([
            'user_id' => 1,
            'hotel_id' => 1,
            'item_id' => 1,
            'customer_name' => 'John Doe',
            'customer_phone' => '+251911123456',
            'order_note' => 'Extra spicy please',
            'order_source' => 'table',
            'number' => 'T-101',
            'order_type' => 'dine-in',
            'order_status' => 'completed',
            'payment_method' => 'Cash on Delivery',
            'payment_status' => 'paid',
            'quantity' => 2.00,
            'subtotal_amount' => 25.00,
            'grand_amount' => 25.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Order::create([
            'user_id' => 2,
            'hotel_id' => 1,
            'item_id' => 2,
            'customer_name' => 'Jane Smith',
            'customer_phone' => '+251922654321',
            'order_note' => 'No onions',
            'order_source' => 'room',
            'number' => 'R-205',
            'order_type' => 'room-service',
            'order_status' => 'pending',
            'payment_method' => 'Telebirr',
            'payment_status' => 'unpaid',
            'quantity' => 1.00,
            'subtotal_amount' => 15.50,
            'grand_amount' => 15.50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Order::create([
            'user_id' => 3,
            'hotel_id' => 2,
            'item_id' => 3,
            'customer_name' => 'Mike Johnson',
            'customer_phone' => '+251933789012',
            'order_note' => 'Delivery ASAP',
            'order_source' => 'table',
            'number' => 'T-15',
            'order_type' => 'takeaway',
            'order_status' => 'processing',
            'payment_method' => 'CBE Birr',
            'payment_status' => 'pending',
            'quantity' => 3.00,
            'subtotal_amount' => 45.75,
            'grand_amount' => 45.75,
        ]);

        Order::create([
            'user_id' => 1,
            'hotel_id' => 2,
            'item_id' => 4,
            'customer_name' => 'Sarah Wilson',
            'customer_phone' => '+251944567890',
            'order_note' => 'Birthday celebration',
            'order_source' => 'room',
            'number' => 'R-310',
            'order_type' => 'dine-in',
            'order_status' => 'completed',
            'payment_method' => 'Amole',
            'payment_status' => 'paid',
            'quantity' => 4.00,
            'subtotal_amount' => 80.00,
            'grand_amount' => 80.00,
        ]);

        Order::create([
            'user_id' => 2,
            'hotel_id' => 1,
            'item_id' => 5,
            'customer_name' => 'David Brown',
            'customer_phone' => '+251955123456',
            'order_note' => 'Gluten free option',
            'order_source' => 'table',
            'number' => 'T-22',
            'order_type' => 'delivery',
            'order_status' => 'cancelled',
            'payment_method' => 'Bank Transfer',
            'payment_status' => 'refunded',
            'quantity' => 1.00,
            'subtotal_amount' => 12.99,
            'grand_amount' => 12.99,
        ]);
    }
}
