<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Hotel; // Assuming your Hotel model is imported here
use App\Models\Role;  // Assuming your Role model is imported here
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        $firstName = $this->faker->firstName();
        $lastName = $this->faker->lastName();
        $baseName = $firstName . ' ' . $lastName;
        
        return [
            // Required Foreign Keys (must link to existing/new records)
            'hotel_id' => Hotel::factory(), // Links to a Hotel
            'role_id' => Role::factory(),   // Links to a Role (assuming Role model exists)

            // Primary Required Fields
            'user_name' => $this->faker->unique()->userName() . $this->faker->randomNumber(2),
            'password' => Hash::make('password'), // Always hash passwords!
            
            // JSONB Field
            'profile_name' => [
                'en' => $baseName,
                'fr' => 'M.' . $lastName, // Example of a French profile name
            ],
            
            // Nullable Fields
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => $this->faker->boolean(75) ? now() : null,
            
            // INTEGER Field
            // Generates a simple 9-digit integer for the phone number field
           'phone_number' => $this->faker->unique()->phoneNumber(), 
            
            // Default/Boolean Fields
            'profile_picture_url' => $this->faker->boolean(40) ? $this->faker->imageUrl() : null,
            'lang' => $this->faker->randomElement(['en', 'fr', 'es']),
            'last_login' => $this->faker->boolean(80) ? $this->faker->dateTimeThisYear() : null,
            'status' => $this->faker->randomElement([1, 2, 3]), // Assuming 1=Active
            
            'remember_token' => Str::random(10),
            
            // Other default/nullable fields are fine to omit if they have defaults/are handled by database.
        ];
    }
}