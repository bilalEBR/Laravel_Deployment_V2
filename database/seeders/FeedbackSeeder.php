<?php

namespace Database\Seeders;

use App\Models\Feedback;
use Illuminate\Database\Seeder;

class FeedbackSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 💡 Mentor Note: We create 50 standard feedback entries.
        // Then, we create 10 specific anonymous entries using the custom state method.
        Feedback::truncate();
        Feedback::factory(10)->create();
        
        Feedback::factory(7)
            ->anonymous() // Use the custom state defined in the factory
            ->create();
    }
}