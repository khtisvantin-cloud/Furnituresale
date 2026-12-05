<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_and_authenticated_profile_and_dashboard_endpoints(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('success', true);

        $admin = User::factory()->create([
            'email' => 'admin.api@example.com',
            'password' => 'secret123',
            'role' => User::ROLE_ADMIN,
        ]);

        $token = $this->loginAndGetToken($admin->email, 'secret123');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin.api@example.com');

        $this->withToken($token)
            ->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => ['counts', 'financials', 'recent_orders'],
            ]);
    }

    public function test_admin_can_manage_inventory_purchasing_stock_and_users_via_api(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.inv@example.com',
            'password' => 'secret123',
            'role' => User::ROLE_ADMIN,
        ]);
        $token = $this->loginAndGetToken($admin->email, 'secret123');

        // Categories CRUD
        $categoryId = $this->withToken($token)
            ->postJson('/api/categories', ['name' => 'Living Room', 'description' => 'Sofas & tables'])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson('/api/categories')->assertOk();
        $this->withToken($token)->getJson("/api/categories/{$categoryId}")->assertOk();
        $this->withToken($token)->putJson("/api/categories/{$categoryId}", ['name' => 'Living Room Updated'])->assertOk();

        // Products CRUD
        $productId = $this->withToken($token)
            ->postJson('/api/products', [
                'name' => 'Oak Coffee Table',
                'category_id' => $categoryId,
                'price' => '250.00',
                'stock' => 5,
                'sku' => 'API-TBL-001',
                'barcode' => '990000000001',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson("/api/products/{$productId}")->assertOk();
        $this->withToken($token)->putJson("/api/products/{$productId}", ['price' => '275.00'])->assertOk();

        // Suppliers CRUD
        $supplierId = $this->withToken($token)
            ->postJson('/api/suppliers', [
                'name' => 'Cambodia Wood Co.',
                'contact_name' => 'Dara',
                'phone' => '012345678',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson('/api/suppliers')->assertOk();
        $this->withToken($token)->getJson("/api/suppliers/{$supplierId}")->assertOk();
        $this->withToken($token)->putJson("/api/suppliers/{$supplierId}", ['phone' => '012999888'])->assertOk();

        // Purchases (restocks product +10 -> stock 15)
        $purchaseId = $this->withToken($token)
            ->postJson('/api/purchases', [
                'supplier_id' => $supplierId,
                'reference' => 'PO-API-001',
                'items' => [
                    ['product_id' => $productId, 'quantity' => 10, 'unit_cost' => '150.00'],
                ],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson('/api/purchases')->assertOk();
        $this->withToken($token)->getJson("/api/purchases/{$purchaseId}")->assertOk();
        $this->assertSame(15, Product::findOrFail($productId)->stock);

        // Stock movements & manual adjustment (-2 -> stock 13)
        $this->withToken($token)
            ->postJson('/api/stock-movements/adjust', [
                'product_id' => $productId,
                'quantity_delta' => -2,
                'reason' => 'Showroom display sample',
            ])
            ->assertCreated();

        $this->withToken($token)->getJson('/api/stock-movements')->assertOk();
        $this->assertSame(13, Product::findOrFail($productId)->stock);

        // Users CRUD
        $staffId = $this->withToken($token)
            ->postJson('/api/users', [
                'name' => 'API Cashier',
                'email' => 'new.cashier@example.com',
                'password' => 'cashier123',
                'role' => User::ROLE_CASHIER,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson('/api/users')->assertOk();
        $this->withToken($token)->getJson("/api/users/{$staffId}")->assertOk();
        $this->withToken($token)->putJson("/api/users/{$staffId}", ['name' => 'API Cashier Updated'])->assertOk();
        $this->withToken($token)->deleteJson("/api/users/{$admin->id}")->assertStatus(400);
        $this->withToken($token)->deleteJson("/api/users/{$staffId}")->assertOk();
    }

    public function test_cashier_can_run_shift_customer_order_payment_and_return_flow_via_api(): void
    {
        $category = Category::create(['name' => 'Chairs', 'description' => '', 'image' => '']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Rattan Dining Chair',
            'price' => '100.00',
            'stock' => 10,
        ]);

        $cashier = User::factory()->create([
            'email' => 'cashier.pos@example.com',
            'password' => 'secret123',
            'role' => User::ROLE_CASHIER,
        ]);
        $token = $this->loginAndGetToken($cashier->email, 'secret123');

        // Cashier cannot access admin-only endpoints
        $this->withToken($token)->getJson('/api/suppliers')->assertForbidden();
        $this->withToken($token)->getJson('/api/users')->assertForbidden();

        // Open shift
        $this->withToken($token)->getJson('/api/cashier-shifts/current')
            ->assertOk()
            ->assertJsonPath('data', null);

        $shiftId = $this->withToken($token)
            ->postJson('/api/cashier-shifts/open', ['opening_cash' => '100.00'])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson('/api/cashier-shifts')->assertOk();

        // Create & update customer
        $customerId = $this->withToken($token)
            ->postJson('/api/customers', [
                'name' => 'Sokha Meas',
                'phone' => '099112233',
                'customer_type' => Customer::TYPE_REGULAR,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson('/api/customers')->assertOk();
        $this->withToken($token)->getJson("/api/customers/{$customerId}")->assertOk();
        $this->withToken($token)->putJson("/api/customers/{$customerId}", ['notes' => 'VIP delivery'])->assertOk();

        // Create partial order ($60 paid of $100)
        $orderResponse = $this->withToken($token)
            ->postJson('/api/orders', [
                'customer_id' => $customerId,
                'payment_method' => 'cash',
                'amount_paid' => '60.00',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ])
            ->assertCreated();

        $orderId = $orderResponse->json('data.id');
        $orderItemId = $orderResponse->json('data.items.0.id');
        $this->assertSame($shiftId, $orderResponse->json('data.cashier_shift_id'));

        $this->withToken($token)->getJson('/api/orders')->assertOk();
        $this->withToken($token)->getJson("/api/orders/{$orderId}")->assertOk();

        // Add remaining payment via /api/orders/{order}/payments
        $this->withToken($token)
            ->postJson("/api/orders/{$orderId}/payments", [
                'amount' => '40.00',
                'payment_method' => 'cash',
            ])
            ->assertCreated()
            ->assertJsonPath('data.balance_due', '0.00');

        $this->withToken($token)->getJson('/api/order-payments')->assertOk();

        // Process return via /api/orders/{order}/returns
        $returnId = $this->withToken($token)
            ->postJson("/api/orders/{$orderId}/returns", [
                'reason' => 'Wrong color',
                'refund_method' => 'cash',
                'items' => [
                    [
                        'order_item_id' => $orderItemId,
                        'quantity' => 1,
                        'restock_quantity' => 1,
                    ],
                ],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->getJson('/api/order-returns')->assertOk();
        $this->withToken($token)->getJson("/api/order-returns/{$returnId}")->assertOk();

        // Close shift (opening 100 + 60 + 40 - 100 refund = 100.00 expected)
        $this->withToken($token)
            ->postJson("/api/cashier-shifts/{$shiftId}/close", [
                'counted_cash' => '100.00',
            ])
            ->assertOk()
            ->assertJsonPath('data.expected_cash', '100.00')
            ->assertJsonPath('data.difference', '0.00');
    }

    private function loginAndGetToken(string $email, string $password): string
    {
        return (string) $this->postJson('/api/login', [
            'email' => $email,
            'password' => $password,
            'device_name' => 'phpunit',
        ])->assertOk()->json('token');
    }
}
