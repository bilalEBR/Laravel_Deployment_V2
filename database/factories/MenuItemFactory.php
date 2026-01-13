<?php
namespace Database\Factories;

use App\Models\MenuItem;
use App\Models\Menucategory; // Import the dependency model
use App\Models\UnitOfMeasurement; // Import the dependency model
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MenuItem>
 */
class MenuItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MenuItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // 1. Efficiently fetch existing IDs from Menucategory
        // We assume the primary key is 'category_id' based on your migration.
        $categoryIds = Menucategory::pluck('category_id')->toArray();
        // Fallback to a valid ID or null if no categories exist (though seeding requires them)
        $categoryId = !empty($categoryIds) ? $this->faker->randomElement($categoryIds) : null;

        // 2. Efficiently fetch existing IDs from UnitOfMeasurement
        // We assume the primary key is 'unit_id' based on your migration.
        $unitIds = UnitOfMeasurement::pluck('unit_id')->toArray();
        $unitId = !empty($unitIds) ? $this->faker->randomElement($unitIds) : null;
        
        // Safety Check: If no dependencies exist, use factory instead
        if (!$categoryId) {
            $categoryId = Menucategory::factory();
        }
        if (!$unitId) {
            $unitId = UnitOfMeasurement::factory();
        }

        return [
            // Foreign Keys
            'category_id' => $categoryId,
            'unit_id' => $unitId, 

            // Matches $table->jsonb('item_name');
            'item_name' => [
                'en' => fake()->unique()->word() . ' ' . fake()->randomElement(['Burger', 'Salad', 'Coffee', 'Wrap']),
                'ar' => 'وجبة ' . fake()->unique()->slug(1),
            ],

            // Matches $table->decimal('unit_price');
            'unit_price' => fake()->randomFloat(2, 5, 100), // Price between 5.00 and 100.00

            // Matches $table->jsonb('item_description')->nullable();
            'item_description' => fake()->optional(0.8)->passthrough([ // 80% chance of value
                'en' => fake()->paragraph(2),
                'ar' => fake()->text(100),
            ]),
            
            // Matches $table->integer('display_order')->default(0);
            'display_order' => fake()->numberBetween(0, 10),

            // Matches $table->boolean('item_status')->default(true);
            'item_status' => true,
            'photo_url'=>fake()->optional()->url(),
        ];
    }
}