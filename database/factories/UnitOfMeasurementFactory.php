<?php

namespace Database\Factories;

use App\Models\UnitOfMeasurement; 
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UnitOfMeasurement>
 */
class UnitOfMeasurementFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = UnitOfMeasurement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Matches $table->jsonb('unit_name');
            'unit_name' => [
                'en' => fake()->randomElement(['Kilogram', 'Liter', 'Piece', 'Dose', 'Serving']),
                'ar' => fake()->randomElement(['كيلوغرام', 'لتر', 'قطعة', 'جرعة', 'وجبة']),
            ],

            // Matches $table->jsonb('abbreviation')->nullable();
            'abbreviation' => fake()->optional()->passthrough([
                'en' => fake()->randomElement(['kg', 'L', 'pc', 'doz']),
                'ar' => fake()->randomElement(['كجم', 'لتر', 'قط', 'دز']),
            ]),

            // Matches $table->jsonb('description')->nullable();
            'description' => fake()->optional(0.5)->passthrough([
                'en' => fake()->sentence(4),
                'ar' => fake()->text(50),
            ]),
            
            // Matches $table->boolean('status')->default(true);
            'status' => true,
        ];
    }
    
    /**
     * Define a state where the unit is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => false,
        ]);
    }
}