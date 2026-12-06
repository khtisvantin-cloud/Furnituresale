<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_render_sale_entry_and_invoice_pages(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::create([
            'name' => 'Oak Dining Chair',
            'barcode' => 'CHAIR-001',
            'price' => '50.00',
            'stock' => 5,
        ]);
        Product::create([
            'name' => 'Out of stock dresser',
            'price' => '200.00',
            'stock' => 0,
        ]);

        $this->actingAs($cashier)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Product catalog')
            ->assertSee('Scan a barcode and press Enter to add the product.')
            ->assertSee('data-product-barcode="CHAIR-001"', false)
            ->assertSee('Oak Dining Chair')
            ->assertSee('Add to cart')
            ->assertSee('Cart')
            ->assertDontSee('Out of stock dresser');

        $this->openCashierShift($cashier);
        $this->post(route('sales.store'), [
            'payment_method' => 'cash',
            'amount_paid' => '50.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        config([
            'store.name' => 'Oak Furniture Shop',
            'store.phone' => '012 345 678',
            'store.address' => 'Phnom Penh',
            'store.logo' => 'images/shop-logo.png',
        ]);

        $this->get(route('sales.show', $order))
            ->assertOk()
            ->assertSee('size: auto', false)
            ->assertSee('Select 80mm thermal paper')
            ->assertSee('SALES RECEIPT')
            ->assertSee('Oak Furniture Shop')
            ->assertSee('012 345 678')
            ->assertSee('Phnom Penh')
            ->assertSee('images/shop-logo.png')
            ->assertSee('Print receipt')
            ->assertSee('INV-000001')
            ->assertSee('Oak Dining Chair')
            ->assertSee('Qty')
            ->assertSee('Balance due')
            ->assertSee('Payment method: Cash')
            ->assertSee('$50.00')
            ->assertSee('Walk-in customer');
    }

    public function test_dashboard_product_link_preselects_available_products_in_the_cart(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $availableProduct = Product::create([
            'name' => 'Oak Dining Chair',
            'price' => '50.00',
            'stock' => 5,
        ]);
        $outOfStockProduct = Product::create([
            'name' => 'Out of stock dresser',
            'price' => '200.00',
            'stock' => 0,
        ]);

        $this->actingAs($cashier)
            ->get(route('sales.create', ['product_id' => $availableProduct->id]))
            ->assertOk()
            ->assertViewHas('selectedProductId', $availableProduct->id)
            ->assertSee('const selectedProductId = "'.$availableProduct->id.'"', false)
            ->assertSee('addProduct(selectedProductId)', false);

        $this->get(route('sales.create', ['product_id' => $outOfStockProduct->id]))
            ->assertOk()
            ->assertViewHas('selectedProductId', null);
    }

    public function test_sale_deducts_stock_and_records_a_partial_payment(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::create([
            'name' => 'Oak Dining Chair',
            'price' => '50.00',
            'stock' => 5,
        ]);

        $this->openCashierShift($cashier);
        $response = $this->actingAs($cashier)->post(route('sales.store'), [
            'customer_name' => 'Jordan Lee',
            'payment_method' => 'cash',
            'amount_paid' => '25.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('sales.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'customer_name' => 'Jordan Lee',
            'total_amount' => '100.00',
            'amount_paid' => '25.00',
            'status' => 'partial',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => '50.00',
        ]);
        $this->assertDatabaseHas('order_payments', [
            'order_id' => $order->id,
            'amount' => '25.00',
            'payment_method' => 'cash',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $cashier->id,
            'movement_type' => StockMovement::TYPE_SALE,
            'quantity_delta' => -2,
            'stock_before' => 5,
            'stock_after' => 3,
            'reference_type' => 'sale',
            'reference_id' => $order->id,
        ]);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_insufficient_stock_does_not_create_a_sale_or_change_inventory(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::create([
            'name' => 'Oak Dining Chair',
            'price' => '50.00',
            'stock' => 1,
        ]);

        $this->openCashierShift($cashier);
        $this->actingAs($cashier)->from(route('sales.create'))->post(route('sales.store'), [
            'customer_name' => 'Jordan Lee',
            'payment_method' => 'cash',
            'amount_paid' => '0.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertRedirect(route('sales.create'))->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_remaining_balance_can_be_paid_but_overpayment_is_rejected(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::create([
            'name' => 'Oak Dining Chair',
            'price' => '100.00',
            'stock' => 2,
        ]);

        $this->openCashierShift($cashier);
        $this->actingAs($cashier)->post(route('sales.store'), [
            'customer_name' => 'Jordan Lee',
            'payment_method' => 'cash',
            'amount_paid' => '25.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);
        $order = Order::query()->firstOrFail();

        $this->post(route('sales.payments.store', $order), [
            'amount' => '75.01',
            'payment_method' => 'card',
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'amount_paid' => '25.00',
            'status' => 'partial',
        ]);

        $this->post(route('sales.payments.store', $order), [
            'amount' => '75.00',
            'payment_method' => 'card',
        ])->assertRedirect(route('sales.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'amount_paid' => '100.00',
            'status' => 'paid',
        ]);
    }

    public function test_cashier_cannot_process_sales_or_payments_without_an_open_shift(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::create([
            'name' => 'Oak Dining Chair',
            'price' => '50.00',
            'stock' => 2,
        ]);

        $this->actingAs($cashier)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'payment_method' => 'cash',
                'amount_paid' => '50.00',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors([
                'shift' => 'Open a cashier shift before processing sales or payments.',
            ]);

        $order = Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Shiftless payment customer',
            'total_amount' => '100.00',
            'amount_paid' => '0.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'unpaid',
            'created_at' => now(),
        ]);

        $this->post(route('sales.payments.store', $order), [
            'amount' => '25.00',
            'payment_method' => 'cash',
        ])->assertSessionHasErrors([
            'shift' => 'Open a cashier shift before processing sales or payments.',
        ]);

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'amount_paid' => '0.00',
        ]);
        $this->assertDatabaseMissing('order_payments', ['order_id' => $order->id]);
    }

    public function test_cashier_cannot_view_or_process_another_cashiers_sale(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherSale = Order::create([
            'user_id' => $otherCashier->id,
            'customer_name' => 'Private Customer',
            'total_amount' => '100.00',
            'amount_paid' => '0.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'unpaid',
            'created_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertDontSee('Private Customer');

        $this->get(route('sales.show', $otherSale))->assertNotFound();

        $this->post(route('sales.payments.store', $otherSale), [
            'amount' => '25.00',
            'payment_method' => 'cash',
        ])->assertNotFound();

        $this->assertDatabaseHas('orders', [
            'id' => $otherSale->id,
            'amount_paid' => '0.00',
            'status' => 'unpaid',
        ]);
        $this->assertDatabaseMissing('order_payments', ['order_id' => $otherSale->id]);
    }

    public function test_discounted_product_uses_discounted_unit_price_in_pos_and_checkout(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::create([
            'name' => 'Teak Lounge Chair',
            'sku' => 'CHAIR-TEAK-10',
            'barcode' => '885999000111',
            'price' => '200.00',
            'discount_percent' => '25.00',
            'stock' => 4,
            'reorder_level' => 5,
            'description' => 'Handcrafted teak lounge chair.',
        ]);

        $this->actingAs($cashier)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('CHAIR-TEAK-10')
            ->assertSee('885999000111')
            ->assertSee('-25% OFF')
            ->assertSee('Low stock')
            ->assertSee('data-price="150.00"', false);

        $this->openCashierShift($cashier);

        $response = $this->actingAs($cashier)->post(route('sales.store'), [
            'customer_name' => 'Sophea Buyer',
            'payment_method' => 'cash',
            'amount_paid' => '300.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $order = Order::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('sales.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total_amount' => '300.00',
            'amount_paid' => '300.00',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => '150.00',
        ]);
    }

    private function openCashierShift(User $cashier): void
    {
        $this->actingAs($cashier)
            ->post(route('cashier.shifts.store'), ['opening_cash' => '0.00'])
            ->assertRedirect(route('cashier.shifts.index'));
    }
}
