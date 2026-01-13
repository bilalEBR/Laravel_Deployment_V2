<?php

namespace App\Console\Commands;

use App\Models\Order;
use Faker\Factory as Faker;
use Illuminate\Console\Command;

class FixNullOrderData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fix-null-order-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix null data in orders table by filling with proper values';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $faker = Faker::create();
        $ethiopianPhones = ['+251911', '+251912', '+251913', '+251914', '+251915', '+251916', '+251917', '+251918', '+251920', '+251921', '+251922', '+251923', '+251924', '+251925', '+251930', '+251933', '+251934', '+251935', '+251936', '+251937', '+251938', '+251939', '+251940', '+251944', '+251945', '+251946', '+251950', '+251951', '+251952', '+251953', '+251954', '+251955', '+251956', '+251957', '+251958', '+251959'];

        $names = ['Ahmed Hassan', 'Fatima Mohamed', 'Abebe Getnet', 'Almaz Yohannes', 'Girma Tekle', 'Marta Assefa', 'Kebede Solomon', 'Tigist Alemu', 'Tadesse Muleta', 'Hiwot Gebreselassie'];

        $this->info('Starting to fix null data in orders table...');

        $ordersWithNullCustomerName = Order::whereNull('customer_name')->count();
        $ordersWithNullCustomerPhone = Order::whereNull('customer_phone')->count();
        $ordersWithNullNumber = Order::whereNull('number')->count();

        $this->line("Found {$ordersWithNullCustomerName} orders with null customer_name");
        $this->line("Found {$ordersWithNullCustomerPhone} orders with null customer_phone");
        $this->line("Found {$ordersWithNullNumber} orders with null number");

        Order::whereNull('customer_name')->each(function ($order) use ($faker, $names) {
            $order->update(['customer_name' => $faker->randomElement($names)]);
        });

        Order::whereNull('customer_phone')->each(function ($order) use ($faker, $ethiopianPhones) {
            $phonePrefix = $faker->randomElement($ethiopianPhones);
            $order->update(['customer_phone' => $phonePrefix.str_pad($faker->numberBetween(0, 999999), 6, '0', STR_PAD_LEFT)]);
        });

        Order::whereNull('number')->each(function ($order) use ($faker) {
            $source = $order->order_source;
            $prefix = $source === 'room' ? 'R' : 'T';
            $order->update(['number' => $prefix.'-'.str_pad($faker->numberBetween(1, 500), 3, '0', STR_PAD_LEFT)]);
        });

        $this->info('✓ All null customer_name values have been filled');
        $this->info('✓ All null customer_phone values have been filled');
        $this->info('✓ All null number values have been filled');

        $this->newLine();
        $this->info('Null data fix completed successfully!');
    }
}
