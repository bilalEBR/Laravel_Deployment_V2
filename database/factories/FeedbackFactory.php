<?php

namespace Database\Factories;

use App\Models\Feedback;
use App\Models\Hotel;
use App\Models\MenuItem; // Assuming your Menu Item model is named MenuItem
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Feedback>
 */
class FeedbackFactory extends Factory
{
    /**
     * The name of the factorys corresponding model.
     *
     * @var string
     */
    protected $model = Feedback::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {

        $item_ids = MenuItem::pluck('item_id')->toArray();
        $itemid = !empty($item_ids) ? $this->faker->randomElement($item_ids) : null;


         $hotel_id = Hotel::pluck('hotel_id')->toArray();
        $hotelid = !empty($hotel_id) ? $this->faker->randomElement($hotel_id) : null;

        return [
            'item_id' =>  $itemid,
            'hotel_id' =>  $hotelid ,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->unique()->phoneNumber(),
            'customer_email' => fake()->unique()->safeEmail(),
            'comment' => fake()->paragraph(3),
            // Generate a rating between 1.0 and 5.0, with one decimal place
            'rating' => fake()->randomFloat(1, 1, 5), 
            'is_annmonous' => fake()->boolean(20), // 20% chance of being anonymous
            'is_verified' => fake()->boolean(90), // 60% chance of being verified
        ];
    }
    
    /**
     * Indicate that the feedback is anonymous.
     */
    public function anonymous(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'customer_name' => 'Anonymous',
                'customer_phone' => 'Unknown',
                'customer_email' => 'anonymous@example.com',
                'is_annmonous' => true,
            ];
        });
    }
}