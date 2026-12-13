<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FurnitureApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_is_public_and_returns_cors_headers(): void
    {
        $response = $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->getJson('/api/health');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_admin_can_run_full_inventory_sales_payment_return_and_shift_api_flow(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-api@example.com',
            'password' => 'secret123',
            'role' => User::ROLE_ADMIN,
        ]);

        // 1. Login & /me
        $login = $this->postJson('/api/login', [
            'email' => 'admin-api@example.com',
            'password' => 'secret123',
            'device_name' => 'android-test',
        ])->assertOk()
            ->assertJsonStructure(['success', 'token_type', 'token', 'expires_at', 'abilities', 'user']);

        $headers = ['Authorization' => 'Bearer '.$login->json('token')];

        $this->withHeaders($headers)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin-api@example.com');

        // 2. Category, Supplier, Product
        $categoryId = $this->withHeaders($headers)
            ->postJson('/api/categories', [
                'name' => 'Dining Tables',
                'description' => 'Solid wood tables',
            ])->assertCreated()->json('data.id');

        $supplierId = $this->withHeaders($headers)
            ->postJson('/api/suppliers', [
                'name' => 'Wood Master Co.',
                'phone' => '012345678',
            ])->assertCreated()->json('data.id');

        $productId = $this->withHeaders($headers)
            ->postJson('/api/products', [
                'name' => 'Oak Table',
                'category_id' => $categoryId,
                'price' => 100.00,
                'stock' => 10,
                'description' => 'Heavy oak',
            ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)
            ->putJson("/api/products/{$productId}", ['price' => 120.00])
            ->assertOk()
            ->assertJsonPath('data.price', '120.00');

        // 3. Purchase (+5 stock -> 15)
        $this->withHeaders($headers)
            ->postJson('/api/purchases', [
                'supplier_id' => $supplierId,
                'reference' => 'PO-API-001',
                'items' => [
                    ['product_id' => $productId, 'quantity' => 5, 'unit_cost' => 70.00],
                ],
            ])->assertCreated();

        $this->assertSame(15, Product::findOrFail($productId)->stock);

        // 4. Manual stock adjustment (+2 -> 17)
        $this->withHeaders($headers)
            ->postJson('/api/stock-movements/adjust', [
                'product_id' => $productId,
                'quantity_delta' => 2,
                'reason' => 'Audit found 2 extra',
            ])->assertCreated();

        $this->assertSame(17, Product::findOrFail($productId)->stock);

        // 5. Customer & Order (buy 3 @ 120 = 360, pay 100 deposit -> stock 14, status partial)
        $customerId = $this->withHeaders($headers)
            ->postJson('/api/customers', [
                'name' => 'Dara Buyer',
                'phone' => '099887766',
                'address' => 'Phnom Penh',
            ])->assertCreated()->json('data.id');

        $orderRes = $this->withHeaders($headers)
            ->postJson('/api/orders', [
                'customer_id' => $customerId,
                'payment_method' => 'cash',
                'amount_paid' => 100.00,
                'items' => [
                    ['product_id' => $productId, 'quantity' => 3],
                ],
            ])->assertCreated();

        $orderId = $orderRes->json('data.id');
        $orderItemId = $orderRes->json('data.items.0.id');
        $this->assertSame('partial', $orderRes->json('data.status'));
        $this->assertSame(14, Product::findOrFail($productId)->stock);

        // 6. Add installment payment (260 -> paid)
        $this->withHeaders($headers)
            ->postJson("/api/orders/{$orderId}/payments", [
                'amount' => 260.00,
                'payment_method' => 'bank_transfer',
                'reference' => 'ABA-9988',
            ])->assertCreated()
            ->assertJsonPath('data.status', 'paid');

        // 7. Return 1 item with restock_quantity = 1 -> stock becomes 15
        $this->withHeaders($headers)
            ->postJson("/api/orders/{$orderId}/returns", [
                'reason' => 'Damaged box, item good',
                'refund_method' => 'cash',
                'items' => [
                    [
                        'order_item_id' => $orderItemId,
                        'quantity' => 1,
                        'restock_quantity' => 1,
                    ],
                ],
            ])->assertCreated();

        $this->assertSame(15, Product::findOrFail($productId)->stock);

        // 8. Cashier shift open -> current -> close
        $shiftId = $this->withHeaders($headers)
            ->postJson('/api/cashier-shifts/open', [
                'opening_cash' => 50.00,
            ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)
            ->getJson('/api/cashier-shifts/current')
            ->assertOk()
            ->assertJsonPath('data.id', $shiftId);

        $this->withHeaders($headers)
            ->postJson("/api/cashier-shifts/{$shiftId}/close", [
                'counted_cash' => 50.00,
            ])->assertOk()
            ->assertJsonPath('data.difference', '0.00');

        // 9. Dashboard summary & stock movements & users
        $this->withHeaders($headers)
            ->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.counts.products', 1)
            ->assertJsonPath('data.counts.orders', 1);

        $this->withHeaders($headers)
            ->getJson('/api/stock-movements?product_id='.$productId)
            ->assertOk();

        $this->withHeaders($headers)
            ->getJson('/api/users')
            ->assertOk();
    }

    public function test_cashier_can_use_sales_and_shifts_api_but_cannot_access_admin_endpoints(): void
    {
        $cashier = User::factory()->create([
            'email' => 'cashier-api@example.com',
            'password' => 'secret123',
            'role' => User::ROLE_CASHIER,
        ]);

        $category = Category::create(['name' => 'Chairs', 'description' => '', 'image' => '']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Dining Chair',
            'price' => 45.00,
            'stock' => 20,
        ]);

        $login = $this->postJson('/api/login', [
            'email' => $cashier->email,
            'password' => 'secret123',
        ])->assertOk();

        $headers = ['Authorization' => 'Bearer '.$login->json('token')];

        // Cashier cannot access admin-only endpoints
        $this->withHeaders($headers)->getJson('/api/suppliers')->assertForbidden();
        $this->withHeaders($headers)->getJson('/api/users')->assertForbidden();

        // Cashier opens shift and creates a sale
        $this->withHeaders($headers)
            ->postJson('/api/cashier-shifts/open', ['opening_cash' => 100.00])
            ->assertCreated();

        $this->withHeaders($headers)
            ->postJson('/api/orders', [
                'customer_name' => 'Walk-in Android Buyer',
                'payment_method' => 'cash',
                'amount_paid' => 90.00,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                ],
            ])->assertCreated()
            ->assertJsonPath('data.status', 'paid');
    }
}
