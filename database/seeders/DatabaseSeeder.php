<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Cities;
use App\Models\MenuItem;
use App\Models\Attachment; 
use App\Models\Promotion;
use Database\Seeders\AttachmentSeeder; // Added this line
use App\Models\Feedback;
use App\Models\UnitOfMeasurement;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Hotel; // Must be used
use App\Models\Role;  // Must be used
use App\Models\MenuCategory;  // Must be used
use Illuminate\Support\Facades\Schema;
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {

  
      Schema::disableForeignKeyConstraints();
        $this->call([
            // RoleSeeder::class, // <-- You should create this
          CitiesTableSeeder::class,
            HotelSeeder::class,
            UnitOfMeasurementSeeder::class,
            MenuCategorySeeder::class,
            MenuItemSeeder::class,
            RoleSeeder::class,  // <- must come before UserSeeder
             UserSeeder::class,
            AttachmentSeeder::class,
            FeedbackSeeder::class,
            PromotionSeeder::class, // <-- Moved after UserSeeder so users exist
        ]);
     Schema::enableForeignKeyConstraints();
        // $role = Role::first();
        // $hotel = Hotel::first(); 
        
        // // Ensure both were found before attempting to create users
        // if (!$role || !$hotel) {
        //      // Handle this case if necessary (e.g., throw an exception or log)
        //      return;
        // }

        // // 3. Create Users, explicitly passing the foreign keys
        // //    The key must be the column name: 'hotel_id' and 'role_id'
        // User::factory(10)->create([
        //     'hotel_id' => $hotel->hotel_id, // Use $hotel->hotel_id if that's your primary key name
        //     'role_id' => $role->role_id,   // Use $role->role_id if that's your primary key name
        // ]);


    // User::factory(10)->create();
    
    }
}
