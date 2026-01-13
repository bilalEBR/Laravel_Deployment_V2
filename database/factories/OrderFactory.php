<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use App\Models\Hotel;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        // Get existing IDs or create new ones
        $userIds = User::pluck('user_id')->toArray();
        $userId = !empty($userIds) ? $this->faker->randomElement($userIds) : User::factory();

        $hotelIds = Hotel::pluck('hotel_id')->toArray();
        $hotelId = !empty($hotelIds) ? $this->faker->randomElement($hotelIds) : Hotel::factory();

        $itemIds = MenuItem::pluck('item_id')->toArray();
        $itemId = !empty($itemIds) ? $this->faker->randomElement($itemIds) : MenuItem::factory();
        $quantity = $this->faker->numberBetween(1, 5);
        $unitPrice = $this->faker->randomFloat(2, 10, 100);
        $subtotal = $quantity * $unitPrice;
        $grandTotal = $subtotal;

        return [
            'user_id' => $userId,
            'hotel_id' => $hotelId,
            'item_id' => $itemId,
            'order_note' => $this->faker->optional(0.3)->sentence(),
            'order_source' => $this->faker->randomElement(['room', 'table']),
            'number' => $this->faker->optional(0.5)->numberBetween(1, 50),
            'order_type' => $this->faker->randomElement(['dine-in', 'takeaway', 'delivery']),
            'order_status' => $this->faker->randomElement(['pending', 'processing', 'completed', 'cancelled']),
            'payment_method' => $this->faker->randomElement(['Cash on Delivery', 'Telebirr', 'CBE Birr', 'Amole', 'Bank Transfer']),
            'payment_status' => $this->faker->randomElement(['unpaid', 'pending', 'paid', 'refunded']),
            'quantity' => $quantity,
            'subtotal_amount' => $subtotal,
            'grand_amount' => $grandTotal,
        ];
    }
}
