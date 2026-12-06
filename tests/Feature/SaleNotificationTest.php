<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\CashierSaleNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_sale_notifies_all_admins_and_supports_poll_and_mark_read(): void
    {
        $adminOne = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin One']);
        $adminTwo = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Two']);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER, 'name' => 'Sophea Cashier']);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER, 'name' => 'Other Cashier']);

        $product = Product::create([
            'name' => 'Oak Dining Table',
            'price' => '250.00',
            'stock' => 10,
        ]);

        CashierShift::create([
            'user_id' => $cashier->id,
            'payment_id_from' => 0,
            'opening_cash' => '100.00',
            'opened_at' => now(),
        ]);

        // Cashier records a sale
        $this->actingAs($cashier)
            ->post(route('sales.store'), [
                'customer_name' => 'Dara Buyer',
                'payment_method' => 'cash',
                'amount_paid' => '250.00',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();

        // Both admins receive the notification; other cashier does not
        $this->assertSame(1, $adminOne->unreadNotifications()->count());
        $this->assertSame(1, $adminTwo->unreadNotifications()->count());
        $this->assertSame(0, $otherCashier->unreadNotifications()->count());

        $notification = $adminOne->unreadNotifications()->firstOrFail();
        $this->assertSame(CashierSaleNotification::class, $notification->type);
        $this->assertSame($order->id, $notification->data['order_id']);
        $this->assertSame('Sophea Cashier', $notification->data['cashier_name']);
        $this->assertSame('250.00', $notification->data['total_amount']);

        // Admin sees the bell & unread badge on dashboard
        $this->actingAs($adminOne)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('adminNotifBellBtn', false)
            ->assertSee('Sophea Cashier sold $250.00');

        // Admin polls JSON notifications
        $this->actingAs($adminOne)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.order_id', $order->id)
            ->assertJsonPath('notifications.0.cashier_name', 'Sophea Cashier')
            ->assertJsonPath('notifications.0.read', false);

        // Admin marks individual notification as read -> redirects to invoice
        $this->actingAs($adminOne)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('sales.show', $order));

        $this->assertSame(0, $adminOne->unreadNotifications()->count());
        $this->assertSame(1, $adminTwo->unreadNotifications()->count());

        // Second admin marks all as read via JSON
        $this->actingAs($adminTwo)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $adminTwo->unreadNotifications()->count());
    }

    public function test_admin_sale_does_not_create_cashier_sale_notification_and_cashier_cannot_access_admin_endpoints(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $product = Product::create([
            'name' => 'Velvet Sofa',
            'price' => '500.00',
            'stock' => 5,
        ]);

        // Admin creates a sale -> no cashier-sale notification dispatched
        $this->actingAs($admin)
            ->post(route('sales.store'), [
                'customer_name' => 'Admin Buyer',
                'payment_method' => 'cash',
                'amount_paid' => '500.00',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, $admin->unreadNotifications()->count());

        // Cashier cannot access admin notification endpoints or see bell
        $this->actingAs($cashier)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertDontSee('adminNotifBellBtn', false);

        $this->actingAs($cashier)
            ->getJson(route('notifications.poll'))
            ->assertForbidden();

        $this->actingAs($cashier)
            ->postJson(route('notifications.read-all'))
            ->assertForbidden();
    }

    public function test_api_cashier_sale_also_notifies_admins(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $cashier = User::factory()->create([
            'email' => 'api.cashier.notif@example.com',
            'password' => 'secret123',
            'role' => User::ROLE_CASHIER,
        ]);

        $product = Product::create([
            'name' => 'Rattan Chair',
            'price' => '120.00',
            'stock' => 5,
        ]);

        CashierShift::create([
            'user_id' => $cashier->id,
            'payment_id_from' => 0,
            'opening_cash' => '50.00',
            'opened_at' => now(),
        ]);

        $token = $this->postJson('/api/login', [
            'email' => 'api.cashier.notif@example.com',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->postJson('/api/orders', [
                'customer_name' => 'API Client',
                'payment_method' => 'cash',
                'amount_paid' => '120.00',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ])
            ->assertCreated();

        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->assertSame('120.00', $admin->unreadNotifications()->firstOrFail()->data['total_amount']);
    }
}
