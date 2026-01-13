<?php

namespace Database\Seeders;

use App\Models\Cities; // <-- Updated to the Cities model
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CitiesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        Cities::truncate();
        Schema::enableForeignKeyConstraints();

        $ethiopianCities = [
            [
                'city_name' => ['en' => 'Addis Ababa', 'am' => 'አዲስ አበባ'],
                'region' => ['en' => 'Addis Ababa', 'am' => 'አዲስ አበባ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 9.0333,
                'longitude' => 38.7000,
            ],
            [
                'city_name' => ['en' => 'Dire Dawa', 'am' => 'ድሬዳዋ'],
                'region' => ['en' => 'Dire Dawa', 'am' => 'ድሬዳዋ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 9.5833,
                'longitude' => 41.8667,
            ],
            [
                'city_name' => ['en' => 'Adama', 'am' => 'አዳማ'],
                'region' => ['en' => 'Oromia', 'am' => 'ኦሮሚያ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 8.5500,
                'longitude' => 39.2667,
            ],
            [
                'city_name' => ['en' => 'Gondar', 'am' => 'ጎንደር'],
                'region' => ['en' => 'Amhara', 'am' => 'አማራ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 12.6000,
                'longitude' => 37.4667,
            ],
            [
                'city_name' => ['en' => 'Mekelle', 'am' => 'መቀሌ'],
                'region' => ['en' => 'Tigray', 'am' => 'ትግራይ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 13.4833,
                'longitude' => 39.4667,
            ],
            [
                'city_name' => ['en' => 'Bahir Dar', 'am' => 'ባህር ዳር'],
                'region' => ['en' => 'Amhara', 'am' => 'አማራ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 11.6000,
                'longitude' => 37.3833,
            ],
            [
                'city_name' => ['en' => 'Hawassa', 'am' => 'ሀዋሳ'],
                'region' => ['en' => 'Sidama', 'am' => 'ሲዳማ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 7.0500,
                'longitude' => 38.4667,
            ],
            [
                'city_name' => ['en' => 'Jimma', 'am' => 'ጅማ'],
                'region' => ['en' => 'Oromia', 'am' => 'ኦሮሚያ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 7.6667,
                'longitude' => 36.8333,
            ],
            [
                'city_name' => ['en' => 'Bishoftu', 'am' => 'ቢሾፍቱ'],
                'region' => ['en' => 'Oromia', 'am' => 'ኦሮሚያ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 8.7500,
                'longitude' => 38.9833,
            ],
            [
                'city_name' => ['en' => 'Dessie', 'am' => 'ደሴ'],
                'region' => ['en' => 'Amhara', 'am' => 'አማራ'],
                'country' => ['en' => 'Ethiopia', 'am' => 'ኢትዮጵያ'],
                'latitude' => 11.1333,
                'longitude' => 39.6333,
            ],
        ];

        foreach ($ethiopianCities as $cityData) {
            Cities::create($cityData);
        }
    }
}