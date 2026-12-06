<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_return_resellable_items_and_refund_a_paid_sale(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '50.00', 3);
        [$order, $orderItem] = $this->createSale($cashier, $product, 2, '50.00', '100.00', '100.00', 'paid');
        $this->openCashierShift($cashier, '100.00');
        $reason = 'Customer returned item <script>alert("xss")</script>';

        $this->actingAs($cashier)
            ->get(route('sales.returns.create', $order))
            ->assertOk()
            ->assertSee('Resellable quantity');

        $this->post(route('sales.returns.store', $order), [
            'items' => [
                $orderItem->id => [
                    'order_item_id' => $orderItem->id,
                    'quantity' => 1,
                    'restock_quantity' => 1,
                ],
            ],
            'reason' => $reason,
            'refund_method' => 'cash',
        ])
            ->assertRedirect(route('sales.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total_amount' => '100.00',
            'amount_paid' => '50.00',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('order_returns', [
            'order_id' => $order->id,
            'processed_by' => $cashier->id,
            'returned_amount' => '50.00',
            'refund_amount' => '50.00',
            'refund_method' => 'cash',
            'reason' => $reason,
        ]);
        $this->assertDatabaseHas('order_return_items', [
            'order_item_id' => $orderItem->id,
            'quantity' => 1,
            'restock_quantity' => 1,
            'unit_price' => '50.00',
        ]);
        $this->assertDatabaseHas('order_payments', [
            'order_id' => $order->id,
            'received_by' => $cashier->id,
            'amount' => '-50.00',
            'payment_method' => 'cash',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $cashier->id,
            'movement_type' => StockMovement::TYPE_RETURN,
            'quantity_delta' => 1,
            'stock_before' => 3,
            'stock_after' => 4,
            'reference_type' => 'return',
        ]);
        $this->assertSame(4, $product->fresh()->stock);

        $this->get(route('sales.show', $order))
            ->assertOk()
            ->assertSee('Return history')
            ->assertSee($reason);
        $this->get(route('cashier.shifts.index'))
            ->assertOk()
            ->assertSee('Net cash movement')
            ->assertSee('$-50.00')
            ->assertSee('$50.00');
        $this->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('Sales value this month')
            ->assertSee('$50.00');
    }

    public function test_returned_value_reduces_the_balance_before_refunding(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '50.00', 3);
        [$order, $orderItem] = $this->createSale($cashier, $product, 2, '50.00', '100.00', '40.00', 'partial');
        $this->openCashierShift($cashier, '0.00');

        $this->actingAs($cashier)
            ->post(route('sales.returns.store', $order), [
                'items' => [
                    $orderItem->id => [
                        'order_item_id' => $orderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 0,
                    ],
                ],
                'reason' => 'One chair was returned.',
                'refund_method' => 'cash',
            ])
            ->assertRedirect(route('sales.show', $order));

        $this->assertDatabaseHas('order_returns', [
            'order_id' => $order->id,
            'returned_amount' => '50.00',
            'refund_amount' => '0.00',
            'refund_method' => null,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'amount_paid' => '40.00',
            'status' => 'partial',
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(3, $product->fresh()->stock);

        $this->get(route('sales.show', $order))
            ->assertOk()
            ->assertSee('$50.00')
            ->assertSee('$10.00');

        $this->post(route('sales.payments.store', $order), [
            'amount' => '10.01',
            'payment_method' => 'card',
        ])->assertSessionHasErrors('amount');

        $this->post(route('sales.payments.store', $order), [
            'amount' => '10.00',
            'payment_method' => 'card',
        ])->assertRedirect(route('sales.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'amount_paid' => '50.00',
            'status' => 'paid',
        ]);
    }

    public function test_cashier_cannot_return_more_than_the_unreturned_quantity(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '50.00', 3);
        [$order, $orderItem] = $this->createSale($cashier, $product, 2, '50.00', '100.00', '0.00', 'unpaid');
        $this->openCashierShift($cashier, '0.00');
        $payload = [
            'items' => [
                $orderItem->id => [
                    'order_item_id' => $orderItem->id,
                    'quantity' => 1,
                    'restock_quantity' => 0,
                ],
            ],
            'reason' => 'First partial return.',
            'refund_method' => 'cash',
        ];
        $this->actingAs($cashier)->post(route('sales.returns.store', $order), $payload);

        $payload['items'][$orderItem->id]['quantity'] = 2;
        $this->from(route('sales.returns.create', $order))
            ->post(route('sales.returns.store', $order), $payload)
            ->assertRedirect(route('sales.returns.create', $order))
            ->assertSessionHasErrors([
                "items.{$orderItem->id}.quantity" => 'Only 1 of this item can still be returned.',
            ]);

        $this->assertDatabaseCount('order_returns', 1);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_resellable_quantity_cannot_exceed_returned_quantity(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '50.00', 3);
        [$order, $orderItem] = $this->createSale($cashier, $product, 2, '50.00', '100.00', '0.00', 'unpaid');
        $this->openCashierShift($cashier, '0.00');

        $this->actingAs($cashier)
            ->from(route('sales.returns.create', $order))
            ->post(route('sales.returns.store', $order), [
                'items' => [
                    $orderItem->id => [
                        'order_item_id' => $orderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 2,
                    ],
                ],
                'reason' => 'Invalid restock quantity.',
                'refund_method' => 'cash',
            ])
            ->assertRedirect(route('sales.returns.create', $order))
            ->assertSessionHasErrors([
                "items.{$orderItem->id}.restock_quantity" => 'The resellable quantity cannot exceed the returned quantity.',
            ]);

        $this->assertDatabaseCount('order_returns', 0);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_cashier_cannot_refund_more_cash_than_the_open_drawer_contains(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '20.00', 3);
        [$order, $orderItem] = $this->createSale($cashier, $product, 1, '20.00', '20.00', '20.00', 'paid');
        $this->openCashierShift($cashier, '5.00');

        $this->actingAs($cashier)
            ->from(route('sales.returns.create', $order))
            ->post(route('sales.returns.store', $order), [
                'items' => [
                    $orderItem->id => [
                        'order_item_id' => $orderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 1,
                    ],
                ],
                'reason' => 'Full return with insufficient drawer cash.',
                'refund_method' => 'cash',
            ])
            ->assertRedirect(route('sales.returns.create', $order))
            ->assertSessionHasErrors([
                'refund_method' => 'There is not enough cash in the open drawer for this refund.',
            ]);

        $this->assertDatabaseCount('order_returns', 0);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_cashier_cannot_return_another_cashiers_sale(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '20.00', 3);
        [$order, $orderItem] = $this->createSale($otherCashier, $product, 1, '20.00', '20.00', '20.00', 'paid');

        $this->actingAs($cashier)
            ->post(route('sales.returns.store', $order), [
                'items' => [
                    $orderItem->id => [
                        'order_item_id' => $orderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 1,
                    ],
                ],
                'reason' => 'Unauthorized return.',
                'refund_method' => 'cash',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('order_returns', 0);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_cashier_cannot_return_an_item_from_a_different_invoice(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $firstProduct = $this->createProduct('Oak chair', '20.00', 3);
        $secondProduct = $this->createProduct('Pine desk', '40.00', 5);
        [$firstOrder] = $this->createSale($cashier, $firstProduct, 1, '20.00', '20.00', '20.00', 'paid');
        [$secondOrder, $secondOrderItem] = $this->createSale($cashier, $secondProduct, 1, '40.00', '40.00', '40.00', 'paid');
        $this->openCashierShift($cashier, '50.00');

        $this->actingAs($cashier)
            ->from(route('sales.returns.create', $firstOrder))
            ->post(route('sales.returns.store', $firstOrder), [
                'items' => [
                    $secondOrderItem->id => [
                        'order_item_id' => $secondOrderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 1,
                    ],
                ],
                'reason' => 'Attempt to return an item from another invoice.',
                'refund_method' => 'cash',
            ])
            ->assertRedirect(route('sales.returns.create', $firstOrder))
            ->assertSessionHasErrors([
                "items.{$secondOrderItem->id}.order_item_id" => 'The selected item does not belong to this sale.',
            ]);

        $this->assertDatabaseCount('order_returns', 0);
        $this->assertSame(3, $firstProduct->fresh()->stock);
        $this->assertSame(5, $secondProduct->fresh()->stock);
    }

    public function test_cashier_must_have_an_open_shift_to_process_a_return(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '20.00', 3);
        [$order, $orderItem] = $this->createSale($cashier, $product, 1, '20.00', '20.00', '20.00', 'paid');

        $this->actingAs($cashier)
            ->from(route('sales.returns.create', $order))
            ->post(route('sales.returns.store', $order), [
                'items' => [
                    $orderItem->id => [
                        'order_item_id' => $orderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 0,
                    ],
                ],
                'reason' => 'Returned without an open shift.',
                'refund_method' => 'card',
            ])
            ->assertRedirect(route('sales.returns.create', $order))
            ->assertSessionHasErrors([
                'shift' => 'Open a cashier shift before processing returns.',
            ]);

        $this->assertDatabaseCount('order_returns', 0);
    }

    public function test_fully_returned_sale_cannot_be_refunded_or_paid_again(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct('Oak chair', '20.00', 3);
        [$order, $orderItem] = $this->createSale($cashier, $product, 1, '20.00', '20.00', '20.00', 'paid');
        $this->openCashierShift($cashier, '0.00');

        $this->actingAs($cashier)
            ->post(route('sales.returns.store', $order), [
                'items' => [
                    $orderItem->id => [
                        'order_item_id' => $orderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 0,
                    ],
                ],
                'reason' => 'The customer returned the only item.',
                'refund_method' => 'card',
            ])
            ->assertRedirect(route('sales.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'amount_paid' => '0.00',
            'status' => 'returned',
        ]);

        $this->from(route('sales.show', $order))
            ->post(route('sales.payments.store', $order), [
                'amount' => '1.00',
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('sales.show', $order))
            ->assertSessionHasErrors([
                'amount' => 'Payments cannot be added to a cancelled or fully returned sale.',
            ]);

        $this->from(route('sales.returns.create', $order))
            ->post(route('sales.returns.store', $order), [
                'items' => [
                    $orderItem->id => [
                        'order_item_id' => $orderItem->id,
                        'quantity' => 1,
                        'restock_quantity' => 0,
                    ],
                ],
                'reason' => 'Duplicate return attempt.',
                'refund_method' => 'card',
            ])
            ->assertRedirect(route('sales.returns.create', $order))
            ->assertSessionHasErrors([
                'items' => 'Returns cannot be processed for a cancelled or fully returned sale.',
            ]);

        $this->assertDatabaseCount('order_returns', 1);
        $this->assertSame(3, $product->fresh()->stock);
    }

    private function createProduct(string $name, string $price, int $stock): Product
    {
        return Product::create([
            'name' => $name,
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    /**
     * @return array{Order, OrderItem}
     */
    private function createSale(
        User $cashier,
        Product $product,
        int $quantity,
        string $unitPrice,
        string $totalAmount,
        string $amountPaid,
        string $status
    ): array {
        $order = Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Return test customer',
            'total_amount' => $totalAmount,
            'amount_paid' => $amountPaid,
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => $status,
            'created_at' => now(),
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'price' => $unitPrice,
        ]);

        if ($amountPaid !== '0.00') {
            OrderPayment::create([
                'order_id' => $order->id,
                'received_by' => $cashier->id,
                'amount' => $amountPaid,
                'payment_method' => 'cash',
                'paid_at' => now(),
            ]);
        }

        return [$order, $orderItem];
    }

    private function openCashierShift(User $cashier, string $openingCash): CashierShift
    {
        $this->actingAs($cashier)
            ->post(route('cashier.shifts.store'), ['opening_cash' => $openingCash])
            ->assertRedirect(route('cashier.shifts.index'));

        return CashierShift::query()
            ->where('user_id', $cashier->id)
            ->whereNull('closed_at')
            ->firstOrFail();
    }
}
