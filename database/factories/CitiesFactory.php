<?php

namespace Database\Factories;

use App\Models\Cities; // Make sure the model is correct
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Cities>
 */
class CitiesFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Cities::class; 

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // JSONB fields
            'city_name' => [
                'en' => fake()->unique()->city(),
                'ar' => 'مدينة ' . fake()->unique()->slug(1),
            ],

            'region' => [
                'en' => fake()->state(),
                'ar' => 'منطقة ' . fake()->slug(1),
            ],

            'country' => [
                'en' => fake()->country(),
                'ar' => 'دولة ' . fake()->slug(1),
            ],

            // Nullable decimals
            'longitude' => fake()->optional()->longitude(),
            'latitude' => fake()->optional()->latitude(),
        ];
    }
}