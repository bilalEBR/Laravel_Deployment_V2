<?php

namespace Database\Factories;

use App\Models\Hotel;
use App\Models\Cities;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Hotel>
 */
class HotelFactory extends Factory
{
    protected $model = Hotel::class;

    public function definition(): array
    {
        return [
            'hotel_name' => [
                'en' => fake()->company() . ' ' . fake()->suffix() . ' Hotel',
                'ar' => fake()->randomLetter() . ' فندق' . fake()->randomAscii(),
            ],
            'star_level' => fake()->randomFloat(1, 1, 5),
            'contact_number' => fake()->unique()->regexify('\+251\d{9}'),
            'email' => fake()->unique()->safeEmail(),

            // Matches $table->string('website_url', 70)->nullable();
            'website_url' => fake()->optional()->url(),

            // Matches $table->decimal('latitude', 10, 8); (NOT NULL - required)
            // Ethiopia coordinates range: latitude 3° to 15°N, longitude 33° to 48°E
            'latitude' => fake()->latitude(3, 15),

            // Matches $table->decimal('longitude', 11, 8); (NOT NULL - required)
            'longitude' => fake()->longitude(33, 48),

            // Matches $table->string('hotel_addressline1')->nullable();
            'hotel_addressline1' => fake()->optional()->streetAddress(),

            // Matches $table->foreignId('city_id')->nullable()->constrained(...)
            // Eloquent factory automatically creates a City if none exists.
            'city_id' => Cities::factory(),

            // Matches $table->jsonb('hotel_description');
            'hotel_description' => [
                'en' => fake()->paragraph(3),
                'ar' => fake()->text(200),
            ],
            'hotel_status' => true,
            'logo_url'=>fake()->optional()->url(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'hotel_status' => false,
        ]);
    }
}
