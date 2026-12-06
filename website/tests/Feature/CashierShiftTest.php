<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderPayment;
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
