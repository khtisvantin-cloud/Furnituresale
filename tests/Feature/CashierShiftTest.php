<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_open_a_shift_with_an_opening_float(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('Open cashier shift')
            ->assertDontSee('New sale');

        $this->actingAs($cashier)
            ->get(route('cashier.shifts.index'))
            ->assertOk()
            ->assertSee('Open a shift');

        $this->post(route('cashier.shifts.store'), ['opening_cash' => '75.00'])
            ->assertRedirect(route('cashier.shifts.index'))
            ->assertSessionHas('success', 'Cashier shift opened successfully.');

        $this->assertDatabaseHas('cashier_shifts', [
            'user_id' => $cashier->id,
            'opening_cash' => '75.00',
            'cash_received' => null,
            'closed_at' => null,
        ]);

        $this->get(route('cashier.shifts.index'))
            ->assertOk()
            ->assertSee('Active shift')
            ->assertSee('$75.00');

        $this->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('New sale')
            ->assertSee('Cashier shift');
    }

    public function test_cashier_cannot_open_more_than_one_shift_or_use_negative_opening_cash(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $this->actingAs($cashier);

        $this->from(route('cashier.shifts.index'))
            ->post(route('cashier.shifts.store'), ['opening_cash' => '-1.00'])
            ->assertRedirect(route('cashier.shifts.index'))
            ->assertSessionHasErrors('opening_cash');

        $this->post(route('cashier.shifts.store'), ['opening_cash' => '25.00'])
            ->assertRedirect(route('cashier.shifts.index'));
        $this->from(route('cashier.shifts.index'))
            ->post(route('cashier.shifts.store'), ['opening_cash' => '30.00'])
            ->assertRedirect(route('cashier.shifts.index'))
            ->assertSessionHasErrors([
                'opening_cash' => 'You already have an open cashier shift.',
            ]);

        $this->assertDatabaseCount('cashier_shifts', 1);
    }

    public function test_closing_a_shift_reconciles_cash_payments_for_that_cashier_only(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $cashOrder = $this->createOrder($cashier);
        $cardOrder = $this->createOrder($cashier);
        $otherOrder = $this->createOrder($otherCashier);
        OrderPayment::create([
            'order_id' => $cashOrder->id,
            'received_by' => $cashier->id,
            'amount' => '75.00',
            'payment_method' => 'cash',
            'paid_at' => '2026-11-26 17:00:00',
        ]);

        $this->travelTo(now()->setDate(2026, 11, 27)->setTime(8, 0)->setMicrosecond(0));
        $this->actingAs($cashier)
            ->post(route('cashier.shifts.store'), ['opening_cash' => '100.00'])
            ->assertRedirect(route('cashier.shifts.index'));
        $shift = CashierShift::query()->firstOrFail();

        OrderPayment::create([
            'order_id' => $cashOrder->id,
            'received_by' => $cashier->id,
            'amount' => '40.00',
            'payment_method' => 'cash',
            'paid_at' => '2026-11-27 09:00:00',
        ]);
        OrderPayment::create([
            'order_id' => $cardOrder->id,
            'received_by' => $cashier->id,
            'amount' => '200.00',
            'payment_method' => 'card',
            'paid_at' => '2026-11-27 09:15:00',
        ]);
        OrderPayment::create([
            'order_id' => $otherOrder->id,
            'received_by' => $otherCashier->id,
            'amount' => '15.00',
            'payment_method' => 'cash',
            'paid_at' => '2026-11-27 09:30:00',
        ]);

        $this->travelTo(now()->setDate(2026, 11, 27)->setTime(10, 0)->setMicrosecond(0));
        $discrepancyNote = 'Cash drawer was short by $2.50 after recount. <script>alert("xss")</script>';
        $this->post(route('cashier.shifts.close', $shift), [
            'counted_cash' => '137.50',
            'discrepancy_note' => $discrepancyNote,
        ])
            ->assertRedirect(route('cashier.shifts.index'))
            ->assertSessionHas('success', 'Cashier shift closed and reconciled successfully.');

        $this->assertDatabaseHas('cashier_shifts', [
            'id' => $shift->id,
            'cash_received' => '40.00',
            'expected_cash' => '140.00',
            'counted_cash' => '137.50',
            'difference' => '-2.50',
            'discrepancy_note' => $discrepancyNote,
        ]);
        $this->get(route('cashier.shifts.index'))
            ->assertOk()
            ->assertSee('Previous shifts')
            ->assertSee('$-2.50')
            ->assertSee($discrepancyNote);
    }

    public function test_cashier_must_provide_a_reason_before_closing_with_a_cash_difference(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $this->actingAs($cashier);
        $this->post(route('cashier.shifts.store'), ['opening_cash' => '50.00']);
        $shift = CashierShift::query()->firstOrFail();

        $this->from(route('cashier.shifts.index'))
            ->post(route('cashier.shifts.close', $shift), ['counted_cash' => '49.75'])
            ->assertRedirect(route('cashier.shifts.index'))
            ->assertSessionHasErrors([
                'discrepancy_note' => 'Please provide a reason for the cash difference.',
            ]);

        $this->assertDatabaseHas('cashier_shifts', [
            'id' => $shift->id,
            'closed_at' => null,
            'counted_cash' => null,
            'discrepancy_note' => null,
        ]);
    }

    public function test_cashier_can_close_a_balanced_shift_without_a_discrepancy_note(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $this->actingAs($cashier);
        $this->post(route('cashier.shifts.store'), ['opening_cash' => '50.00']);
        $shift = CashierShift::query()->firstOrFail();

        $this->post(route('cashier.shifts.close', $shift), ['counted_cash' => '50.00'])
            ->assertRedirect(route('cashier.shifts.index'))
            ->assertSessionHas('success', 'Cashier shift closed and reconciled successfully.');

        $this->assertDatabaseHas('cashier_shifts', [
            'id' => $shift->id,
            'counted_cash' => '50.00',
            'difference' => '0.00',
            'discrepancy_note' => null,
        ]);
    }

    public function test_cashier_cannot_close_another_cashiers_shift(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $shift = CashierShift::create([
            'user_id' => $otherCashier->id,
            'opening_cash' => '50.00',
            'opened_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->post(route('cashier.shifts.close', $shift), ['counted_cash' => '50.00'])
            ->assertNotFound();

        $this->assertDatabaseHas('cashier_shifts', [
            'id' => $shift->id,
            'closed_at' => null,
        ]);
    }

    public function test_admin_cannot_access_cashier_shift_management(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('cashier.shifts.index'))
            ->assertForbidden();
    }

    public function test_cashier_dashboard_monthly_summary_renders_donut_chart_and_khmer_translations(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        // Empty state: 0% collection rate and gray base ring
        $this->actingAs($cashier)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee("This month's summary")
            ->assertSee('Collection Rate')
            ->assertSee('0%')
            ->assertSee('#E5E7EB', false);

        // Create a $200.00 order with $150.00 collected (75% collection rate, $50.00 / 25% outstanding)
        $order = Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Donut Chart Client',
            'total_amount' => '200.00',
            'amount_paid' => '150.00',
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        OrderPayment::create([
            'order_id' => $order->id,
            'received_by' => $cashier->id,
            'amount' => '150.00',
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('75%')
            ->assertSee('25%')
            ->assertSee('$200.00')
            ->assertSee('$150.00')
            ->assertSee('$50.00')
            ->assertSee('#143A28', false)
            ->assertSee('#D9A05B', false)
            ->assertSee('Collected')
            ->assertSee('Outstanding');

        // Verify Khmer localization
        $this->actingAs($cashier)
            ->withSession(['locale' => 'km'])
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('សង្ខេបប្រចាំខែនេះ')
            ->assertSee('អត្រាប្រមូលប្រាក់')
            ->assertSee('ប្រមូលបាន')
            ->assertSee('នៅជំពាក់')
            ->assertSee('ការលក់')
            ->assertSee('តម្លៃសរុប');
    }

    public function test_sales_payments_and_returns_are_linked_to_active_cashier_shift(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::create([
            'name' => 'Teak Lounge Chair',
            'price' => '100.00',
            'stock' => 10,
        ]);

        $this->actingAs($cashier)
            ->post(route('cashier.shifts.store'), ['opening_cash' => '50.00'])
            ->assertRedirect(route('cashier.shifts.index'));

        $shift = CashierShift::query()->where('user_id', $cashier->id)->firstOrFail();

        // 1. Partial cash sale ($60 paid of $100)
        $this->post(route('sales.store'), [
            'customer_name' => 'Shift Client',
            'payment_method' => 'cash',
            'amount_paid' => '60.00',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame($shift->id, $order->cashier_shift_id);
        $this->assertTrue($order->cashierShift->is($shift));

        // 2. Remaining payment ($40 cash)
        $this->post(route('sales.payments.store', $order), [
            'amount' => '40.00',
            'payment_method' => 'cash',
        ])->assertRedirect(route('sales.show', $order));

        // 3. Return item with cash refund ($100)
        $orderItem = $order->items()->firstOrFail();
        $this->post(route('sales.returns.store', $order), [
            'reason' => 'Customer changed mind',
            'refund_method' => 'cash',
            'items' => [
                [
                    'order_item_id' => $orderItem->id,
                    'quantity' => 1,
                    'restock_quantity' => 1,
                ],
            ],
        ])->assertRedirect(route('sales.show', $order));

        $orderReturn = OrderReturn::query()->latest('id')->firstOrFail();
        $this->assertSame($shift->id, $orderReturn->cashier_shift_id);
        $this->assertTrue($orderReturn->cashierShift->is($shift));

        $shift->load(['orders', 'payments', 'returns']);
        $this->assertCount(1, $shift->orders);
        $this->assertCount(3, $shift->payments); // $60 + $40 - $100
        $this->assertCount(1, $shift->returns);
        $this->assertTrue($shift->payments->every(fn (OrderPayment $p): bool => $p->cashier_shift_id === $shift->id));
    }

    public function test_admin_and_cashier_dashboards_share_the_same_sales_trend_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $adminOrder = Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Admin Sale Client',
            'total_amount' => '300.00',
            'amount_paid' => '300.00',
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_at' => now()->subDay(),
        ]);
        OrderPayment::create([
            'order_id' => $adminOrder->id,
            'received_by' => $admin->id,
            'amount' => '300.00',
            'payment_method' => 'cash',
            'paid_at' => now()->subDay(),
        ]);

        $cashierOrder = Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Cashier Sale Client',
            'total_amount' => '150.00',
            'amount_paid' => '150.00',
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_at' => now(),
        ]);
        OrderPayment::create([
            'order_id' => $cashierOrder->id,
            'received_by' => $cashier->id,
            'amount' => '150.00',
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);

        $adminTrend = $this->actingAs($admin)
            ->get(route('showroom.index'))
            ->assertOk()
            ->viewData('salesTrend');

        $cashierTrend = $this->actingAs($cashier)
            ->get(route('showroom.index'))
            ->assertOk()
            ->viewData('salesTrend');

        $this->assertSame($adminTrend, $cashierTrend);
    }

    private function createOrder(User $cashier): Order
    {
        return Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Shift test customer',
            'total_amount' => '250.00',
            'amount_paid' => '0.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'unpaid',
            'created_at' => now(),
        ]);
    }
}
