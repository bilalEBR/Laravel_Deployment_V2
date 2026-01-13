<?php

namespace Database\Seeders;

use App\Models\Hotel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
class HotelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Creates one primary hotel
        // Hotel::factory()->create([
        //     'hotel_name' => 'Flagship Gemini Resort',
        //     'hotel_rate' => 4.8,
        // ]);
        Schema::disableForeignKeyConstraints();
        Hotel::truncate();
        Schema::enableForeignKeyConstraints();
        // Creates 9 more random hotels using the factory
        Hotel::factory(9)->create(); 
    }
}