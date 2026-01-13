<?php
namespace Database\Seeders;
use App\Models\Promotion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
class PromotionSeeder extends Seeder
{
    public function run(): void
    {

               Schema::disableForeignKeyConstraints();
         Promotion::truncate();
        Schema::enableForeignKeyConstraints();


        // 5 Manual Promotions (realistic & multilingual)
        Promotion::create([
            'promotion_name' => [
                'en' => 'New Year Special - 25% OFF Everything!',
                'am' => 'የአዲስ ዓመት ልዩ ቅናሽ - 25% ቅናሽ በሁሉም!',
                'or' => 'Ayyaana Hagayyaa - 25% Off Hunda!',
            ],
            'hotel_id'        => 1,
            'item_id'         => null, // applies to whole hotel
            'previous_price'  => null,
            'discount_value'  => 25.00,
            'discount_type' => json_encode(['en'=>'percentage','am'=>'percentage','or'=>'percentage']),
            'description'     => [
                'en' => 'Celebrate the New Year with us! Get 25% off on all items.',
                'am' => 'አዲሱን ዓመት ከእኛ ጋር ክበሩ! በሁሉም እቃዎች ላይ 25% ቅናሽ ያግኙ።',
                'or' => 'Ayyaana haaraa waliin nurratti! Hunda irratti 25% off argadhu!',
            ],
            'usage_limit_total' => 200,
            'start_date'       => '2025-12-30',
            'end_date'         => '2026-01-05',
            'start_time'       => null,
            'end_time'         => null,
            'is_active'        => true,
        ]);

        Promotion::create([
            'promotion_name' => [
                'en' => 'Weekend Breakfast - Buy 1 Get 1 Free',
                'am' => 'የሳምንት መጨረሻ ቁርስ - አንድ ይግዙ አንድ በነፃ',
                'or' => 'Qopheessaa Dilbataa - Tokko Bittaa Tokko Malee',
            ],
            'hotel_id'        => 1,
            'item_id'         => 12, // assume item_id 12 is breakfast
            'previous_price'  => 280.00,
            'discount_value'  => 100.00,
            'discount_type' => json_encode(['en'=>'percentage','am'=>'percentage','or'=>'percentage']),
            'description'     => [
                'en' => 'Only on Saturday & Sunday from 7:00 AM to 11:00 AM',
                'am' => 'ቅዳሜ እና እሑድ ብቻ ከጠዋቱ 7:00 እስከ 11:00',
                'or' => 'Dilbataa fi Kamiisa qofa, 7:00 AM - 11:00 AM',
            ],
            'usage_limit_total' => 50,
            'start_date'       => '2025-12-06',
            'end_date'         => '2026-03-30',
            'start_time'       => '07:00',
            'end_time'         => '11:00',
            'is_active'        => true,
        ]);

        Promotion::create([
            'promotion_name' => [
                'en' => 'Happy Hour - 40% OFF Coffee & Drinks',
                'am' => 'ደስታ ሰዓት - 40% ቅናሽ ቡና እና መጠጦች',
                'or' => 'Saaatina Gammachuu - 40% Off Bunna fi Dhugaatii',
            ],
            'hotel_id'        => 1,
            'item_id'         => null,
            'previous_price'  => null,
            'discount_value'  => 40.00,
            'discount_type' => json_encode(['en'=>'percentage','am'=>'percentage','or'=>'percentage']),
            'description'     => [
                'en' => 'Every day from 3:00 PM to 6:00 PM',
                'am' => 'በየዕለቱ ከቀኑ 3:00 እስከ 6:00',
                'or' => 'Guyyuu 3:00 PM - 6:00 PM',
            ],
            'usage_limit_total' => null,
            'start_date'       => '2025-12-01',
            'end_date'         => '2026-06-30',
            'start_time'       => '15:00',
            'end_time'         => '18:00',
            'is_active'        => true,
        ]);

        Promotion::create([
            'promotion_name' => [
                'en' => 'Family Pizza Night - 20% OFF Large Pizzas',
                'am' => 'የቤተሰብ ፒዛ ምሽት - 20% ቅናሽ ትላልቅ ፒዛዎች',
                'or' => 'Pizza Guyyaa Maatii - 20% Off Pizza Guddaa',
            ],
            'hotel_id'        => 1,
            'item_id'         => 45, // large pizza
            'previous_price'  => 650.00,
            'discount_value'  => 20.00,
            'discount_type' => json_encode(['en'=>'percentage','am'=>'percentage','or'=>'percentage']),
            'description'     => [
                'en' => 'Friday & Saturday only, 5:00 PM - 11:00 PM',
                'am' => 'አርብ እና ቅዳሜ ብቻ፣ ከምሽቱ 5:00 እስከ 11:00',
                'or' => 'Jimaata fi Sanbata qofa, 5:00 PM - 11:00 PM',
            ],
            'usage_limit_total' => 100,
            'start_date'       => '2025-12-05',
            'end_date'         => '2026-04-30',
            'start_time'       => '17:00',
            'end_time'         => '23:00',
            'is_active'        => true,
        ]);

        Promotion::create([
            'promotion_name' => [
                'en' => 'Lunch Combo - Fixed ETB 199',
                'am' => 'የምሳ ኮምቦ - ቋሚ 199 ብር',
                'or' => 'Nyaata Galgalaa - 199 Birr qofa',
            ],
            'hotel_id'        => 1,
            'item_id'         => 23,
            'previous_price'  => 350.00,
            'discount_value'  => 151.00,
           'discount_type' => json_encode(['en'=>'percentage','am'=>'percentage','or'=>'percentage']),
            'description'     => [
                'en' => 'Main dish + drink + dessert for only 199 Birr',
                'am' => 'ዋና ምግብ + መጠጥ + ጣፋጭ ምግብ በ199 ብር ብቻ',
                'or' => 'Nyaata gosa addaa + dhugaatii + misirra misaa 199 qofa',
            ],
            'usage_limit_total' => null,
            'start_date'       => '2025-12-01',
            'end_date'         => null,
            'start_time'       => '11:30',
            'end_time'         => '15:00',
            'is_active'        => true,
        ]);

        // 10 more promotions using the factory
        Promotion::factory(10)->create();
    }
}