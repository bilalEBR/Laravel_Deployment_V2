<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Role>
 */
class RoleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Role::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Note: 'role_id' is handled automatically by the database

            // Matches $table->string('role_name');
            'role_name' => fake()->randomElement(['System Admin','Hotel Admin','Customer','Chef','Delivery Person']),

            // Matches $table->string('role_description');
            'role_description' => fake()->sentence(5), 
        ];
    }

    /**
     * Define a state for the main 'Admin' role.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_name' => 'Admin',
            'role_description' => 'Superuser with full control over the system.',
        ]);
    }
}