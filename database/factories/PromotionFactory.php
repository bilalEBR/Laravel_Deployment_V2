<?php

namespace Database\Factories;

use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

class PromotionFactory extends Factory
{
    protected $model = Promotion::class;

    public function definition(): array
    {
        return [
            'promotion_name' => [
                'en' => $this->faker->sentence(3),
                'am' => $this->faker->realText(40),
                'or' => $this->faker->realText(40),
            ],

            'item_name' => [
                'en' => $this->faker->word(),
                'am' => $this->faker->word(),
                'or' => $this->faker->word(),
            ],

            'hotel_id' => \App\Models\Hotel::inRandomOrder()->first()?->hotel_id ?? 1,

            'item_id' => $this->faker->optional(0.4)->randomElement(
                \App\Models\MenuItem::pluck('item_id')->toArray()
            ), // 40% chance of being item-specific, otherwise null

            'previous_price' => $this->faker->optional(0.7)->numberBetween(100, 5000),

            'discount_value' => $this->faker->randomFloat(2, 5, 80),

            'discount_type' => [
                'en' => $this->faker->randomElement(['percentage', 'fixed_amount']),
                'am' => $this->faker->randomElement(['percentage', 'fixed_amount']),
                'or' => $this->faker->randomElement(['percentage', 'fixed_amount']),
            ],

            'description' => [
                'en' => $this->faker->paragraph(),
                'am' => $this->faker->realText(100),
                'or' => $this->faker->realText(100),
            ],

            'usage_limit_total' => $this->faker->optional(0.3)->numberBetween(10, 500),

            'start_date' => $this->faker->dateTimeBetween('-1 month', '+1 week')->format('Y-m-d'),
            'end_date'   => $this->faker->optional(0.8)->dateTimeBetween('+1 week', '+6 months')?->format('Y-m-d'),

            'start_time' => $this->faker->optional(0.6)->time('H:i'),
            'end_time'   => $this->faker->optional(0.6)->time('H:i'),

            'is_active' => $this->faker->boolean(90), // 90% active
        ];
    }
}