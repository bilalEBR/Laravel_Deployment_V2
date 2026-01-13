<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Hotel;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Test cashier dashboard functionality
 * Requirements: 1.1, 1.2, 1.4, 1.5
 */
class CashierDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected $cashier;
    protected $hotel;
    protected $menuItem;

    protected function setUp(): void
    {
        parent::setUp();

        // Create hotel
        $this->hotel = Hotel::factory()->create(['hotel_name' => 'Test Hotel']);

        // Create cashier role
        $cashierRole = Role::firstOrCreate(
            ['role_name' => 'Cashier'],
            [
                'role_id' => 6,
                'display_name' => 'Cashier',
                'role_description' => 'Cashier role for testing',
                'level' => 6
            ]
        );

        // Create cashier
        $this->cashier = User::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'role_id' => $cashierRole->role_id,
        ]);

        // Create menu category first (menu items belong to categories which belong to hotels)
        $category = \App\Models\MenuCategory::factory()->create([
            'hotel_id' => $this->hotel->hotel_id
        ]);
        
        // Create menu item
        $this->menuItem = MenuItem::factory()->create([
            'category_id' => $category->category_id
        ]);
    }

    /**
     * Test that statistics are calculated correctly for today's orders
     * Requirements: 1.2, 1.4
     */
    public function test_statistics_calculated_correctly_for_today()
    {
        Sanctum::actingAs($this->cashier);

        // Create orders with different payment statuses for today
        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'pending',
            'grand_amount' => 100.00,
            'created_at' => now(),
        ]);

        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'pending',
            'grand_amount' => 150.00,
            'created_at' => now(),
        ]);

        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'paid',
            'grand_amount' => 200.00,
            'created_at' => now(),
        ]);

        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'paid',
            'grand_amount' => 250.00,
            'created_at' => now(),
        ]);

        // Create an order from yesterday (should not be included)
        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'paid',
            'grand_amount' => 500.00,
            'created_at' => now()->subDay(),
        ]);

        $response = $this->getJson('/api/cashier/payment-stats');

        $response->assertStatus(200);
        $response->assertJson([
            'statistics' => [
                'total_orders' => 4,
                'pending_payments' => 2,
                'completed_payments' => 2,
                'total_revenue' => 450.00, // Only paid orders: 200 + 250
            ],
        ]);
    }

    /**
     * Test statistics with no orders
     * Requirements: 1.2, 1.4
     */
    public function test_statistics_with_no_orders()
    {
        Sanctum::actingAs($this->cashier);

        $response = $this->getJson('/api/cashier/payment-stats');

        $response->assertStatus(200);
        $response->assertJson([
            'statistics' => [
                'total_orders' => 0,
                'pending_payments' => 0,
                'completed_payments' => 0,
                'total_revenue' => 0,
            ],
        ]);
    }

    /**
     * Test statistics only include orders from cashier's hotel
     * Requirements: 1.2, 7.1
     */
    public function test_statistics_only_include_own_hotel_orders()
    {
        Sanctum::actingAs($this->cashier);

        // Create order for cashier's hotel
        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'paid',
            'grand_amount' => 100.00,
            'created_at' => now(),
        ]);

        // Create order for another hotel
        $otherHotel = Hotel::factory()->create();
        $otherCategory = \App\Models\MenuCategory::factory()->create([
            'hotel_id' => $otherHotel->hotel_id
        ]);
        $otherMenuItem = MenuItem::factory()->create(['category_id' => $otherCategory->category_id]);
        Order::factory()->create([
            'hotel_id' => $otherHotel->hotel_id,
            'item_id' => $otherMenuItem->item_id,
            'payment_status' => 'paid',
            'grand_amount' => 500.00,
            'created_at' => now(),
        ]);

        $response = $this->getJson('/api/cashier/payment-stats');

        $response->assertStatus(200);
        $response->assertJson([
            'statistics' => [
                'total_orders' => 1,
                'completed_payments' => 1,
                'total_revenue' => 100.00, // Only own hotel's order
            ],
        ]);
    }

    /**
     * Test statistics with different payment statuses
     * Requirements: 1.2, 1.4
     */
    public function test_statistics_with_various_payment_statuses()
    {
        Sanctum::actingAs($this->cashier);

        // Create orders with all payment statuses
        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'unpaid',
            'grand_amount' => 50.00,
            'created_at' => now(),
        ]);

        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'pending',
            'grand_amount' => 100.00,
            'created_at' => now(),
        ]);

        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'paid',
            'grand_amount' => 150.00,
            'created_at' => now(),
        ]);

        Order::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'item_id' => $this->menuItem->item_id,
            'payment_status' => 'refunded',
            'grand_amount' => 200.00,
            'created_at' => now(),
        ]);

        $response = $this->getJson('/api/cashier/payment-stats');

        $response->assertStatus(200);
        $response->assertJson([
            'statistics' => [
                'total_orders' => 4,
                'pending_payments' => 1,
                'completed_payments' => 1, // Only 'paid' status
                'total_revenue' => 150.00, // Only 'paid' orders
            ],
        ]);
    }

    /**
     * Test that unauthenticated users cannot access dashboard stats
     * Requirements: 7.1
     */
    public function test_unauthenticated_users_cannot_access_dashboard_stats()
    {
        $response = $this->getJson('/api/cashier/payment-stats');
        $response->assertStatus(401);
    }

    /**
     * Test that non-cashier users cannot access dashboard stats
     * Requirements: 7.1
     */
    public function test_non_cashier_users_cannot_access_dashboard_stats()
    {
        // Create a waiter role user
        $waiterRole = Role::firstOrCreate(
            ['role_name' => 'Waiter'],
            [
                'role_id' => 4,
                'display_name' => 'Waiter',
                'role_description' => 'Waiter role for testing',
                'level' => 4
            ]
        );

        $waiter = User::factory()->create([
            'hotel_id' => $this->hotel->hotel_id,
            'role_id' => $waiterRole->role_id,
        ]);

        Sanctum::actingAs($waiter);

        $response = $this->getJson('/api/cashier/payment-stats');
        $response->assertStatus(403);
    }
}
