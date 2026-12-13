<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerController;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_and_update_customer_with_type_and_map_or_telegram_link(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('btn-forest-brand', false)
            ->assertSee('Add customer')
            ->assertSee('Customer directory')
            ->assertSee('Regular')
            ->assertSee('VIP')
            ->assertSee('Contractor/Company')
            ->assertSee('Telegram / Google Maps Link')
            ->assertSee('name="phone"', false)
            ->assertSee('required', false);

        $this->post(route('customers.store'), [
            'name' => 'Sokha Furniture Client',
            'phone' => '012-888-999',
            'email' => 'sokha@example.com',
            'customer_type' => Customer::TYPE_VIP,
            'map_or_telegram_link' => '@sokha_client',
            'address' => 'Phnom Penh',
            'notes' => 'Prefers weekend delivery',
        ])->assertRedirect(route('customers.index'))
            ->assertSessionHas('success', 'Customer saved successfully.');

        $customer = Customer::query()->where('email', 'sokha@example.com')->firstOrFail();
        $this->assertSame(Customer::TYPE_VIP, $customer->customer_type);
        $this->assertSame('@sokha_client', $customer->map_or_telegram_link);
        $this->assertSame('https://t.me/sokha_client', $customer->safeExternalLink());

        $this->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Sokha Furniture Client')
            ->assertSee('VIP')
            ->assertSee('https://t.me/sokha_client', false);

        $this->put(route('customers.update', $customer), [
            'name' => 'Sokha Interior Studio',
            'phone' => '012-888-999',
            'email' => 'sokha@example.com',
            'customer_type' => Customer::TYPE_CORPORATE,
            'map_or_telegram_link' => 'https://maps.google.com/?q=11.5564,104.9282',
            'address' => 'BKK1, Phnom Penh',
        ])->assertRedirect(route('customers.index'))
            ->assertSessionHas('success', 'Customer updated successfully.');

        $customer->refresh();
        $this->assertSame('Sokha Interior Studio', $customer->name);
        $this->assertSame(Customer::TYPE_CORPORATE, $customer->customer_type);
        $this->assertSame('https://maps.google.com/?q=11.5564,104.9282', $customer->safeExternalLink());
        $this->assertFalse($customer->isTelegramLink());
    }

    public function test_customer_directory_filters_by_search_customer_type_and_payment_status(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $vipDue = Customer::create([
            'name' => 'Dara VIP',
            'phone' => '011-111-111',
            'email' => 'dara@example.com',
            'customer_type' => Customer::TYPE_VIP,
        ]);
        $corporatePaid = Customer::create([
            'name' => 'Vanna Contractor',
            'phone' => '012-222-222',
            'email' => 'vanna@example.com',
            'customer_type' => Customer::TYPE_CORPORATE,
        ]);

        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $vipDue->id,
            'customer_name' => $vipDue->name,
            'total_amount' => 500.00,
            'amount_paid' => 200.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $corporatePaid->id,
            'customer_name' => $corporatePaid->name,
            'total_amount' => 320.00,
            'amount_paid' => 320.00,
            'shipping_address' => 'Siem Reap',
            'payment_method' => 'cash',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('$500.00')
            ->assertSee('$300.00')
            ->assertSee('balance-badge-due', false)
            ->assertSee('$320.00')
            ->assertSee('balance-badge-clear', false);

        $this->actingAs($cashier)
            ->get(route('customers.index', ['customer_type' => Customer::TYPE_VIP]))
            ->assertOk()
            ->assertSee('Dara VIP')
            ->assertDontSee('Vanna Contractor');

        $this->actingAs($cashier)
            ->get(route('customers.index', ['search' => 'vanna@example.com']))
            ->assertOk()
            ->assertSee('Vanna Contractor')
            ->assertDontSee('Dara VIP');

        $this->actingAs($cashier)
            ->get(route('customers.index', ['payment_status' => CustomerController::PAYMENT_STATUS_HAS_BALANCE_DUE]))
            ->assertOk()
            ->assertSee('Dara VIP')
            ->assertDontSee('Vanna Contractor');

        $ajaxResponse = $this->actingAs($cashier)
            ->getJson(route('customers.index', [
                'partial' => 1,
                'payment_status' => CustomerController::PAYMENT_STATUS_HAS_BALANCE_DUE,
            ]));

        $ajaxResponse->assertOk()
            ->assertJsonPath('total', 1);

        $this->assertStringContainsString('Dara VIP', (string) $ajaxResponse->json('table_html'));
        $this->assertStringNotContainsString('Vanna Contractor', (string) $ajaxResponse->json('table_html'));
        $this->assertStringContainsString('payment_status=has_balance_due', (string) $ajaxResponse->json('export_url'));
    }

    public function test_customer_directory_export_csv_respects_active_filters_and_neutralizes_formulas(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $dueCustomer = Customer::create([
            'name' => '=Formula Client',
            'phone' => '015-333-444',
            'email' => 'formula@example.com',
            'customer_type' => Customer::TYPE_CORPORATE,
        ]);
        $paidCustomer = Customer::create([
            'name' => 'Paid Client',
            'phone' => '016-555-666',
            'customer_type' => Customer::TYPE_REGULAR,
        ]);

        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $dueCustomer->id,
            'customer_name' => $dueCustomer->name,
            'total_amount' => 450.00,
            'amount_paid' => 150.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'bank',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $paidCustomer->id,
            'customer_name' => $paidCustomer->name,
            'total_amount' => 100.00,
            'amount_paid' => 100.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($cashier)
            ->get(route('customers.export', [
                'payment_status' => CustomerController::PAYMENT_STATUS_HAS_BALANCE_DUE,
            ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=Formula Client", $csv);
        $this->assertStringContainsString('450.00', $csv);
        $this->assertStringContainsString('300.00', $csv);
        $this->assertStringNotContainsString('Paid Client', $csv);
    }

    public function test_customer_history_endpoint_returns_invoices_and_payment_summary(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $customer = Customer::create([
            'name' => 'Sophea Design',
            'phone' => '017-999-000',
            'email' => 'sophea@example.com',
            'customer_type' => Customer::TYPE_VIP,
        ]);

        $paidOrder = Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'total_amount' => 250.00,
            'amount_paid' => 250.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'completed',
            'created_at' => now()->subDay(),
        ]);

        $partialOrder = Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'total_amount' => 400.00,
            'amount_paid' => 150.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'bank',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->getJson(route('customers.history', $customer))
            ->assertOk()
            ->assertJsonPath('customer.name', 'Sophea Design')
            ->assertJsonPath('customer.orders_count', 2)
            ->assertJsonPath('customer.total_spent', '650.00')
            ->assertJsonPath('customer.balance_due', '250.00')
            ->assertJsonCount(2, 'orders')
            ->assertJsonPath('orders.0.id', $partialOrder->id)
            ->assertJsonPath('orders.0.payment_status', 'partial')
            ->assertJsonPath('orders.0.balance_due', '250.00')
            ->assertJsonPath('orders.1.id', $paidOrder->id)
            ->assertJsonPath('orders.1.payment_status', 'paid')
            ->assertJsonPath('orders.1.balance_due', '0.00');
    }

    public function test_staff_can_delete_customer_and_preserve_linked_orders(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $customer = Customer::create([
            'name' => 'Removable Client',
            'phone' => '018-444-555',
        ]);

        $order = Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'total_amount' => 180.00,
            'amount_paid' => 180.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'customer_id' => null,
            'customer_name' => 'Removable Client',
        ]);
    }

    public function test_customer_directory_paginates_results(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        for ($i = 1; $i <= 12; $i++) {
            Customer::create([
                'name' => sprintf('Customer %02d', $i),
                'phone' => sprintf('010-000-%03d', $i),
            ]);
        }

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Customer 01')
            ->assertSee('Customer 10')
            ->assertDontSee('Customer 11')
            ->assertSee('page=2', false);

        $this->actingAs($cashier)
            ->get(route('customers.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Customer 11')
            ->assertSee('Customer 12');
    }

    public function test_customer_validation_requires_name_and_phone_and_rejects_invalid_type_and_unsafe_link(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)
            ->from(route('customers.index'))
            ->post(route('customers.store'), [
                'name' => '',
                'phone' => '',
                'customer_type' => 'invalid_tier',
                'map_or_telegram_link' => 'javascript:alert(1)',
            ])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasErrors(['name', 'phone', 'customer_type', 'map_or_telegram_link']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_customer_form_displays_khmer_customer_type_labels(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        Customer::create([
            'name' => 'Sokha Khmer Client',
            'phone' => '012-999-888',
            'customer_type' => Customer::TYPE_REGULAR,
            'address' => 'Phnom Penh',
        ]);

        $this->actingAs($cashier)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            // Page & KPI titles
            ->assertSee('អតិថិជន')
            ->assertSee('អតិថិជនសរុប')
            ->assertSee('អតិថិជនថ្មីខែនេះ')
            ->assertSee('អតិថិជននៅជំពាក់ប្រាក់')
            // Form title & fields
            ->assertSee('បន្ថែមអតិថិជនថ្មី')
            ->assertSee('ឈ្មោះ')
            ->assertSee('លេខទូរស័ព្ទ')
            ->assertSee('អ៊ីមែល')
            ->assertSee('ប្រភេទអតិថិជន')
            ->assertSee('ទូទៅ')
            ->assertSee('VIP')
            ->assertSee('ក្រុមហ៊ុន/អ្នកម៉ៅការ')
            ->assertSee('អាសយដ្ឋាន')
            ->assertSee('តំណភ្ជាប់ផែនទី ឬ Telegram')
            ->assertSee('កំណត់ចំណាំ')
            // Directory title & table columns
            ->assertSee('បញ្ជីឈ្មោះអតិថិជន')
            ->assertSee('ទំនាក់ទំនង')
            ->assertSee('ប្រភេទ')
            ->assertSee('ចំនួនទិញ')
            ->assertSee('សរុបការទិញ')
            ->assertSee('ប្រាក់ជំពាក់')
            ->assertSee('សកម្មភាព')
            // Buttons
            ->assertSee('រក្សាទុកអតិថិជន')
            ->assertSee('កែប្រែ')
            ->assertSee('មើលប្រវត្តិ')
            ->assertSee('លុប')
            ->assertSee('ទាញយក Excel/CSV');
    }

    public function test_customer_kpi_summary_cards_display_accurate_metrics(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $oldCustomer = Customer::create([
            'name' => 'Old Month Client',
            'phone' => '010-111-111',
        ]);
        $oldCustomer->forceFill(['created_at' => now()->subMonths(2)])->save();

        $newDueCustomer = Customer::create([
            'name' => 'New Due Client',
            'phone' => '010-222-222',
        ]);

        $newPaidCustomer = Customer::create([
            'name' => 'New Paid Client',
            'phone' => '010-333-333',
            'customer_type' => Customer::TYPE_VIP,
        ]);

        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $oldCustomer->id,
            'customer_name' => $oldCustomer->name,
            'total_amount' => 300.00,
            'amount_paid' => 100.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $newDueCustomer->id,
            'customer_name' => $newDueCustomer->name,
            'total_amount' => 500.00,
            'amount_paid' => 150.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'bank',
            'status' => 'partial',
            'created_at' => now(),
        ]);

        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $newPaidCustomer->id,
            'customer_name' => $newPaidCustomer->name,
            'total_amount' => 250.00,
            'amount_paid' => 250.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Total Customers')
            ->assertSee('New Customers This Month')
            ->assertSee('Total Customer Revenue')
            ->assertSee('Customers with Outstanding Balance')
            ->assertSee('$1,050.00')
            ->assertSee('$550.00')
            ->assertSee('customerFormDrawer', false)
            ->assertSee('customer-avatar', false)
            ->assertSee('js-copy-phone', false)
            ->assertSee('js-quick-customer-pill', false)
            ->assertViewHas('kpiSummary', [
                'total_customers' => 3,
                'new_this_month' => 2,
                'outstanding_customers_count' => 2,
                'total_balance_due' => 550.0,
            ])
            ->assertViewHas('customerRevenueSummary', [
                'total_revenue' => 1050.0,
                'vip_customers_count' => 1,
            ]);

        $this->assertNotNull($response);
    }

    public function test_customer_row_new_sale_link_preselects_customer_on_pos_page(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $customer = Customer::create([
            'name' => 'Sophal Showroom VIP',
            'phone' => '081-475-594',
            'customer_type' => Customer::TYPE_VIP,
            'address' => 'Siem Reap',
        ]);

        $posUrl = route('sales.create', ['customer_id' => $customer->id]);

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee($posUrl, false);

        $this->actingAs($cashier)
            ->get($posUrl)
            ->assertOk()
            ->assertViewHas('selectedCustomer', fn (?Customer $selected): bool => $selected?->id === $customer->id)
            ->assertSee('name="customer_id"', false)
            ->assertSee('value="Sophal Showroom VIP"', false);
    }
}
