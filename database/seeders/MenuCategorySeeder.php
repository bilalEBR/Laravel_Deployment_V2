<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MenuCategory;
use Illuminate\Support\Facades\Schema;

class MenuCategorySeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        MenuCategory::truncate();

        Schema::enableForeignKeyConstraints();

        MenuCategory::factory(30)->create();
    }
}
