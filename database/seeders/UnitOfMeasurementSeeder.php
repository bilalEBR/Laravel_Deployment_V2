<?php

namespace Database\Seeders;

use App\Models\UnitOfMeasurement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class UnitOfMeasurementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Clear the table before seeding
        Schema::disableForeignKeyConstraints();
        UnitOfMeasurement::truncate();
        Schema::enableForeignKeyConstraints();

        // 2. Create reliable, fixed units
        UnitOfMeasurement::factory()->create([
            'unit_name' => ['en' => 'Kilogram', 'ar' => 'كيلوغرام'],
            'abbreviation' => ['en' => 'kg', 'ar' => 'كجم'],
        ]);
        
        UnitOfMeasurement::factory()->create([
            'unit_name' => ['en' => 'Serving', 'ar' => 'وجبة'],
            'abbreviation' => ['en' => 'serv', 'ar' => 'و'],
        ]);
        
        UnitOfMeasurement::factory()->create([
            'unit_name' => ['en' => 'Piece', 'ar' => 'قطعة'],
            'abbreviation' => ['en' => 'pc', 'ar' => 'قط'],
        ]);

        // 3. Create 10 more random units using the factory defaults
        UnitOfMeasurement::factory(10)->create();
    }
}