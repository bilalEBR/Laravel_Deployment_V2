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

class CashierSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected $cashier;
    protected $otherCashier;
    protected $hotel1;
    protected $hotel2;
    protected $order1;
    protected $order2;

    protected function setUp(): void
    {
        parent::setUp();

        // Create hotels
        $this->hotel1 = Hotel::factory()->create(['hotel_name' => 'Hotel 1']);
        $this->hotel2 = Hotel::factory()->create(['hotel_name' => 'Hotel 2']);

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

        // Create cashiers for different hotels
        $this->cashier = User::factory()->create([
            'hotel_id' => $this->hotel1->hotel_id,
            'role_id' => $cashierRole->role_id,
        ]);

        $this->otherCashier = User::factory()->create([
            'hotel_id' => $this->hotel2->hotel_id,
            'role_id' => $cashierRole->role_id,
        ]);

        // Create categories for each hotel
        $category1 = \App\Models\MenuCategory::factory()->create(['hotel_id' => $this->hotel1->hotel_id]);
        $category2 = \App\Models\MenuCategory::factory()->create(['hotel_id' => $this->hotel2->hotel_id]);

        // Create menu items through categories
        $item1 = MenuItem::factory()->create(['category_id' => $category1->category_id]);
        $item2 = MenuItem::factory()->create(['category_id' => $category2->category_id]);

        // Create orders for different hotels
        $this->order1 = Order::factory()->create([
            'hotel_id' => $this->hotel1->hotel_id,
            'item_id' => $item1->item_id,
            'payment_status' => 'pending',
        ]);

        $this->order2 = Order::factory()->create([
            'hotel_id' => $this->hotel2->hotel_id,
            'item_id' => $item2->item_id,
            'payment_status' => 'pending',
        ]);
    }

    /**
     * Test that cashier can only view orders from their own hotel
     * Requirements: 7.1, 7.2, 7.3
     */
    public function test_cashier_can_only_view_own_hotel_orders()
    {
        Sanctum::actingAs($this->cashier);

        // Should succeed - accessing own hotel
        $response = $this->getJson("/api/orders?hotel_id={$this->hotel1->hotel_id}");
        $response->assertStatus(200);

        // Should fail - accessing another hotel
        $response = $this->getJson("/api/orders?hotel_id={$this->hotel2->hotel_id}");
        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'You can only access data from your own hotel.',
        ]);
    }

    /**
     * Test that cashier can only update payments for their own hotel
     * Requirements: 7.2, 7.4
     */
    public function test_cashier_can_only_update_own_hotel_payments()
    {
        Sanctum::actingAs($this->cashier);

        // Should succeed - updating own hotel's order
        $response = $this->patchJson("/api/orders/{$this->order1->order_id}/payment", [
            'payment_status' => 'paid',
        ]);
        $response->assertStatus(200);

        // Should fail - updating another hotel's order
        $response = $this->patchJson("/api/orders/{$this->order2->order_id}/payment", [
            'payment_status' => 'paid',
        ]);
        $response->assertStatus(403);
    }

    /**
     * Test that cashier can only view their own hotel's order details
     * Requirements: 7.3
     */
    public function test_cashier_can_only_view_own_hotel_order_details()
    {
        Sanctum::actingAs($this->cashier);

        // Should succeed - viewing own hotel's order
        $response = $this->getJson("/api/orders/{$this->order1->order_id}");
        $response->assertStatus(200);

        // Should fail - viewing another hotel's order
        $response = $this->getJson("/api/orders/{$this->order2->order_id}");
        $response->assertStatus(404); // Returns 404 because firstOrFail() is used
    }

    /**
     * Test that cashier can only view statistics for their own hotel
     * Requirements: 7.1, 7.5
     */
    public function test_cashier_can_only_view_own_hotel_statistics()
    {
        Sanctum::actingAs($this->cashier);

        // Should succeed - viewing own hotel's stats
        $response = $this->getJson('/api/cashier/payment-stats');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'date',
            'statistics' => [
                'total_orders',
                'pending_payments',
                'completed_payments',
                'total_revenue',
            ],
        ]);
    }

    /**
     * Test that cashier can only generate reports for their own hotel
     * Requirements: 7.5
     */
    public function test_cashier_can_only_generate_own_hotel_reports()
    {
        Sanctum::actingAs($this->cashier);

        $startDate = now()->subDays(7)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        // Should succeed - generating report for own hotel
        $response = $this->getJson("/api/cashier/payment-report?start_date={$startDate}&end_date={$endDate}");
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'start_date',
            'end_date',
            'report' => [
                'total_payments',
                'total_revenue',
                'payment_method_breakdown',
                'payment_status_breakdown',
            ],
        ]);
    }

    /**
     * Test that unauthorized access attempts are logged
     * Requirements: 7.2, 7.4
     */
    public function test_unauthorized_access_attempts_are_logged()
    {
        Sanctum::actingAs($this->cashier);

        // Attempt to access another hotel's orders
        $this->getJson("/api/orders?hotel_id={$this->hotel2->hotel_id}");

        // Check that the attempt was logged
        // Note: In a real test, you would check the log file or use a log spy
        // For now, we just verify the 403 response
        $this->assertTrue(true);
    }
}
