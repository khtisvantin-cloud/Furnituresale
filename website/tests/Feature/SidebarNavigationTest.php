<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_shows_groups_badges_and_user_card(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Vantin Admin']);

        Product::create(['name' => 'Low Chair', 'price' => 50, 'stock' => 2, 'reorder_level' => 5]);
        Product::create(['name' => 'Empty Table', 'price' => 90, 'stock' => 0, 'reorder_level' => 3]);
        Product::create(['name' => 'Plenty Sofa', 'price' => 300, 'stock' => 20, 'reorder_level' => 4]);

        Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Walk-in customer',
            'total_amount' => 200,
            'amount_paid' => 50,
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('sidebar-section-label', false)
            ->assertSee('Main')
            ->assertSee('Purchasing')
            ->assertSee('Insights')
            ->assertSee('Settings')
            ->assertSee('sidebar-badge sidebar-badge-danger', false)
            ->assertSee('2 product(s) at or below the low-stock alert')
            ->assertSee('1 sale(s) with balance due')
            ->assertSee('sidebar-user-card', false)
            ->assertSee('Vantin Admin')
            ->assertSee('sidebar-logout-btn', false)
            ->assertDontSee('sidebar-showcase', false);
    }

    public function test_cashier_sidebar_hides_admin_groups_and_only_counts_own_due_sales(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        Order::create([
            'user_id' => $otherCashier->id,
            'customer_name' => 'Walk-in customer',
            'total_amount' => 100,
            'amount_paid' => 0,
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'unpaid',
            'created_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Main')
            ->assertSee('Insights')
            ->assertDontSee('Purchasing')
            ->assertDontSee(route('staff.index'), false)
            ->assertDontSee('sale(s) with balance due');
    }

    public function test_sidebar_groups_render_in_khmer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('locale.switch', ['locale' => 'km']))->assertRedirect();

        $this->actingAs($admin)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('ទូទៅ')
            ->assertSee('ការទិញចូល')
            ->assertSee('ការកំណត់');
    }
}
