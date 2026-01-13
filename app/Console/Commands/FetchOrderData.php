<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class FetchOrderData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fetch-order-data {--limit=10} {--hotel_id=} {--order_status=} {--payment_status=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch and display real order data from database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('═══════════════════════════════════════════════════════════');
        $this->info('FETCHING REAL ORDER DATA FROM DATABASE');
        $this->info('═══════════════════════════════════════════════════════════');
        $this->newLine();

        $totalOrders = Order::count();
        $this->info("📊 Total Orders in Database: {$totalOrders}");

        $this->info("\n📈 Order Statistics:");
        $this->line('   Order Status Breakdown:');
        $statusCounts = Order::selectRaw('order_status, COUNT(*) as count')
            ->groupBy('order_status')
            ->get();
        foreach ($statusCounts as $status) {
            $this->line("     • {$status->order_status}: {$status->count}");
        }

        $this->line("\n   Payment Status Breakdown:");
        $paymentCounts = Order::selectRaw('payment_status, COUNT(*) as count')
            ->groupBy('payment_status')
            ->get();
        foreach ($paymentCounts as $payment) {
            $this->line("     • {$payment->payment_status}: {$payment->count}");
        }

        $this->line("\n   Order Type Breakdown:");
        $typeCounts = Order::selectRaw('order_type, COUNT(*) as count')
            ->groupBy('order_type')
            ->get();
        foreach ($typeCounts as $type) {
            $this->line("     • {$type->order_type}: {$type->count}");
        }

        $limit = $this->option('limit');
        $hotelId = $this->option('hotel_id');
        $orderStatus = $this->option('order_status');
        $paymentStatus = $this->option('payment_status');

        $query = Order::query();

        if ($hotelId) {
            $query->where('hotel_id', $hotelId);
        }
        if ($orderStatus) {
            $query->where('order_status', $orderStatus);
        }
        if ($paymentStatus) {
            $query->where('payment_status', $paymentStatus);
        }

        $orders = $query->with('item', 'user', 'hotel')
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get();

        $this->newLine();
        $this->info("📋 Sample Orders (Last {$limit}):");
        $this->newLine();

        if ($orders->isEmpty()) {
            $this->warn('No orders found with the given filters.');

            return;
        }

        $headers = ['Order ID', 'Customer', 'Phone', 'Hotel', 'Item', 'Amount', 'Status', 'Payment'];
        $rows = [];

        foreach ($orders as $order) {
            $hotelName = 'N/A';
            if ($order->hotel && isset($order->hotel->hotel_name)) {
                $hotelName = $order->hotel->hotel_name;
            }

            $itemName = 'N/A';
            if ($order->item && isset($order->item->item_name)) {
                $itemName = $order->item->item_name;
            }

            $this->line(sprintf(
                '  ID: %-5d | Customer: %-20s | Phone: %-15s | Amount: %8.2f | Status: %-12s | Payment: %-10s',
                $order->order_id,
                substr($order->customer_name ?? 'N/A', 0, 20),
                substr($order->customer_phone ?? 'N/A', 0, 15),
                $order->grand_amount,
                $order->order_status,
                $order->payment_status
            ));
        }

        $this->newLine();
        $this->info('✓ Data fetch completed successfully!');
        $this->info('═══════════════════════════════════════════════════════════');
    }
}
