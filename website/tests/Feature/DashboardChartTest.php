<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_cashier_dashboards_render_clean_inventory_overview_and_sales_trend_charts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $beds = Category::create(['name' => 'Bed']);
        $chairs = Category::create(['name' => 'Chair']);

        Product::create([
            'name' => 'King Platform Bed',
            'category_id' => $beds->id,
            'price' => 850.00,
            'stock' => 15,
            'reorder_level' => 4,
        ]);
        Product::create([
            'name' => 'Accent Lounge Chair',
            'category_id' => $chairs->id,
            'price' => 220.00,
            'stock' => 3,
            'reorder_level' => 5,
        ]);
        Product::create([
            'name' => 'Sold Out Stool',
            'category_id' => $chairs->id,
            'price' => 95.00,
            'stock' => 0,
            'reorder_level' => 2,
        ]);

        $order = Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Chart Test Client',
            'total_amount' => 850.00,
            'amount_paid' => 500.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        OrderPayment::create([
            'order_id' => $order->id,
            'received_by' => $cashier->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);

        // Admin Dashboard: Inventory overview Donut + Category bar + Sales Trend
        $this->actingAs($admin)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertViewHas('stockBreakdown', [
                'in_stock' => 1,
                'low_stock' => 1,
                'out_of_stock' => 1,
            ])
            ->assertSee('id="inventoryOverviewCard"', false)
            ->assertSee('inv-donut-slice', false)
            ->assertSee('inv-cat-bar-track', false)
            ->assertSee('Healthy stock')
            ->assertSee('Stock by category')
            ->assertSee('id="salesTrendCard"', false)
            ->assertSee('7d Sales')
            ->assertSee('7d Collected')
            ->assertSee('$850.00')
            ->assertSee('$500.00');

        // Khmer localization on Admin & Cashier Dashboards
        $this->actingAs($admin)
            ->withSession(['locale' => 'km'])
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('ទិដ្ឋភាពទូទៅនៃស្តុក')
            ->assertSee('ស្តុកល្អ')
            ->assertSee('ស្តុកតាមប្រភេទទំនិញ')
            ->assertSee('លក់ ៧ ថ្ងៃ')
            ->assertSee('ប្រមូលបាន ៧ ថ្ងៃ');

        $this->actingAs($cashier)
            ->withSession(['locale' => 'km'])
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('id="thisMonthSummaryCard"', false)
            ->assertSee('id="salesTrendCard"', false)
            ->assertSee('លក់ ៧ ថ្ងៃ')
            ->assertSee('ប្រមូលបាន ៧ ថ្ងៃ');
    }
}
