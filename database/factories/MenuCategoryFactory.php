<?php

namespace Database\Factories;

use App\Models\MenuCategory; // Assuming your model is named Menucategory
use App\Models\Hotel;        // We need the Hotel model to get IDs
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Menucategory>
 */
class MenuCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MenuCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Get a list of all existing Hotel IDs
        $hotelIds = Hotel::pluck('hotel_id')->toArray();

        // Safety check and random selection
        $randomHotelId = !empty($hotelIds) ? fake()->randomElement($hotelIds) : 1;
        
        return [
            // Note: 'category_id' is handled automatically by the database

            // Assign a random existing hotel ID
            'hotel_id' => $randomHotelId, 

            // Matches $table->string('category_name');
            'category_name' => fake()->randomElement([
                'Appetizers', 'Main Courses', 'Beverages', 'Desserts', 'Breakfast', 'Specials'
            ]),

            // Matches $table->text('category_description')->nullable();
            'category_description' => fake()->optional()->sentence(8), // Often null, sometimes a sentence

            // Matches $table->boolean('is_category_active')->default(true);
            'is_category_active' => fake()->boolean(90), // 90% chance of being true
        ];
    }
}