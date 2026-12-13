<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_report_filters_orders_and_summarizes_payments_for_selected_dates(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin',
            'role' => User::ROLE_ADMIN,
        ]);
        $insideOrder = Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Avery Customer',
            'total_amount' => '100.00',
            'amount_paid' => '40.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => '2026-11-05 10:00:00',
        ]);
        Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Older Customer',
            'total_amount' => '500.00',
            'amount_paid' => '500.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_at' => '2026-10-31 10:00:00',
        ]);
        Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Cancelled Customer',
            'total_amount' => '250.00',
            'amount_paid' => '0.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'cancelled',
            'created_at' => '2026-11-06 10:00:00',
        ]);

        $this->actingAs($admin)
            ->get(route('reports.sales', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Sales report')
            ->assertSee('Export to Excel')
            ->assertSee('Print')
            ->assertSee('From')
            ->assertSee('INV-'.str_pad((string) $insideOrder->id, 6, '0', STR_PAD_LEFT))
            ->assertDontSee('Older Customer')
            ->assertDontSee('Cancelled Customer')
            ->assertViewHas('summary', fn ($summary): bool => (int) $summary->total_orders === 1
                && (float) $summary->net_sales === 100.0
                && (float) $summary->returned_amount === 0.0
                && (float) $summary->amount_collected === 40.0
                && (float) $summary->balance_due === 60.0);
    }

    public function test_sales_report_subtracts_returns_from_net_sales_and_balance(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin',
            'role' => User::ROLE_ADMIN,
        ]);
        $order = Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Returned item customer',
            'total_amount' => '100.00',
            'amount_paid' => '40.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => '2026-11-05 10:00:00',
        ]);
        OrderReturn::create([
            'order_id' => $order->id,
            'processed_by' => $admin->id,
            'returned_amount' => '20.00',
            'refund_amount' => '0.00',
            'refund_method' => null,
            'reason' => 'Returned before payment was complete.',
            'returned_at' => '2026-11-06 10:00:00',
        ]);

        $this->actingAs($admin)
            ->get(route('reports.sales', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Net sales')
            ->assertSee('Returns: $20.00')
            ->assertSee('$80.00')
            ->assertViewHas('summary', fn ($summary): bool => (int) $summary->total_orders === 1
                && (float) $summary->net_sales === 80.0
                && (float) $summary->returned_amount === 20.0
                && (float) $summary->amount_collected === 40.0
                && (float) $summary->balance_due === 40.0);

        $this->get(route('reports.sales.export', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertDownload('furniture-sales-report.csv')
            ->assertStreamedContent(
                "\xEF\xBB\xBFInvoice,Date,Customer,Cashier,\"Net total (USD)\",\"Returned (USD)\",\"Net paid (USD)\",\"Balance (USD)\",\"Payment method\",Status\r\n"
                ."INV-000001,\"2026-11-05 10:00:00\",\"Returned item customer\",Admin,80.00,20.00,40.00,40.00,cash,partial\r\n"
            );
    }

    public function test_sales_export_escapes_spreadsheet_formulas_and_exports_selected_orders(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin',
            'role' => User::ROLE_ADMIN,
        ]);
        Order::create([
            'user_id' => $admin->id,
            'customer_name' => '=2+2',
            'total_amount' => '100.00',
            'amount_paid' => '40.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => '2026-11-05 10:00:00',
        ]);
        Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Outside Date Range',
            'total_amount' => '500.00',
            'amount_paid' => '500.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_at' => '2026-10-31 10:00:00',
        ]);

        $this->actingAs($admin)
            ->get(route('reports.sales.export', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertDownload('furniture-sales-report.csv')
            ->assertStreamedContent(
                "\xEF\xBB\xBFInvoice,Date,Customer,Cashier,\"Net total (USD)\",\"Returned (USD)\",\"Net paid (USD)\",\"Balance (USD)\",\"Payment method\",Status\r\n"
                ."INV-000001,\"2026-11-05 10:00:00\",'=2+2,Admin,100.00,0.00,40.00,60.00,cash,partial\r\n"
            );
    }

    public function test_sales_report_rejects_a_start_date_after_end_date(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->from(route('reports.sales'))
            ->get(route('reports.sales', ['from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertRedirect(route('reports.sales'))
            ->assertSessionHasErrors([
                'from' => 'The start date must be on or before the end date.',
            ]);
    }

    public function test_sales_report_rejects_a_date_that_does_not_match_the_expected_format(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->from(route('reports.sales'))
            ->get(route('reports.sales', ['from' => 'November 1, 2026']))
            ->assertRedirect(route('reports.sales'))
            ->assertSessionHasErrors([
                'from' => 'The from field must match the format Y-m-d.',
            ]);
    }

    public function test_cashier_can_view_and_export_reports_for_all_cashiers(): void
    {
        $cashier = User::factory()->create([
            'name' => 'Front Cashier',
            'role' => User::ROLE_CASHIER,
        ]);
        $otherCashier = User::factory()->create([
            'name' => 'Other Cashier',
            'role' => User::ROLE_CASHIER,
        ]);
        $ownOrder = Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Walk-in Customer',
            'total_amount' => '100.00',
            'amount_paid' => '100.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_at' => '2026-11-05 10:00:00',
        ]);
        $otherOrder = Order::create([
            'user_id' => $otherCashier->id,
            'customer_name' => 'Other Customer',
            'total_amount' => '200.00',
            'amount_paid' => '100.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => '2026-11-05 11:00:00',
        ]);

        $this->actingAs($cashier)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Furniture inventory report');
        $this->get(route('reports.export'))
            ->assertOk()
            ->assertDownload('furniture-inventory-report.csv');

        $this->get(route('reports.sales', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Walk-in Customer')
            ->assertSee('Other Customer')
            ->assertSee(route('sales.show', ['order' => $ownOrder->id]), false)
            ->assertDontSee(route('sales.show', ['order' => $otherOrder->id]), false)
            ->assertViewHas('summary', fn ($summary): bool => (int) $summary->total_orders === 2
                && (float) $summary->net_sales === 300.0);

        $this->get(route('reports.sales.export', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertDownload('furniture-sales-report.csv')
            ->assertStreamedContent(
                "\xEF\xBB\xBFInvoice,Date,Customer,Cashier,\"Net total (USD)\",\"Returned (USD)\",\"Net paid (USD)\",\"Balance (USD)\",\"Payment method\",Status\r\n"
                ."INV-000001,\"2026-11-05 10:00:00\",\"Walk-in Customer\",\"Front Cashier\",100.00,0.00,100.00,0.00,cash,paid\r\n"
                ."INV-000002,\"2026-11-05 11:00:00\",\"Other Customer\",\"Other Cashier\",200.00,0.00,100.00,100.00,cash,partial\r\n"
            );

        $this->get(route('sales.show', $otherOrder))->assertNotFound();
    }

    public function test_sales_report_and_export_support_legacy_orders_without_payment_and_customer_columns(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin',
            'role' => User::ROLE_ADMIN,
        ]);
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['customer_id']);
            $table->dropColumn(['amount_paid', 'customer_id']);
        });
        try {
            $order = Order::create([
                'user_id' => $admin->id,
                'customer_name' => 'Avery Customer',
                'total_amount' => '100.00',
                'shipping_address' => 'In-store pickup',
                'payment_method' => 'cash',
                'status' => 'paid',
                'created_at' => '2026-11-05 10:00:00',
            ]);

            $this->actingAs($admin)
                ->get(route('reports.sales', ['from' => '2026-11-01', 'to' => '2026-11-30']))
                ->assertOk()
                ->assertSee('does not store payment amounts')
                ->assertSee('Avery Customer')
                ->assertDontSee(route('sales.show', ['order' => $order->id]))
                ->assertViewHas('hasPaidAmount', false)
                ->assertViewHas('summary', fn ($summary): bool => (int) $summary->total_orders === 1
                    && (float) $summary->amount_collected === 100.0
                    && (float) $summary->balance_due === 0.0);

            $this->get(route('reports.sales.export', ['from' => '2026-11-01', 'to' => '2026-11-30']))
                ->assertOk()
                ->assertDownload('furniture-sales-report.csv')
                ->assertStreamedContent(
                    "\xEF\xBB\xBFInvoice,Date,Customer,Cashier,\"Net total (USD)\",\"Returned (USD)\",\"Net paid (USD)\",\"Balance (USD)\",\"Payment method\",Status\r\n"
                    ."INV-000001,\"2026-11-05 10:00:00\",\"Avery Customer\",Admin,100.00,0.00,100.00,0.00,cash,paid\r\n"
                );
        } finally {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedInteger('customer_id')->nullable()->index();
                $table->decimal('amount_paid', 10, 2)->default(0);
            });
        }
    }

    public function test_inventory_and_sales_reports_render_donut_charts_and_khmer_translations(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::create(['name' => 'Sofa']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Teak Lounge Sofa',
            'price' => '450.00',
            'stock' => 4,
            'reorder_level' => 5,
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'km'])
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('របាយការណ៍ស្តុកគ្រឿងសង្ហារិម')
            ->assertSee('ការបែងចែកស្តុកតាមប្រភេទទំនិញ')
            ->assertSee('ទាញយក Excel')
            ->assertSee('invCategoryDistributionCard', false);

        $this->actingAs($admin)
            ->withSession(['locale' => 'km'])
            ->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('របាយការណ៍លក់')
            ->assertSee('ថ្ងៃនេះ')
            ->assertSee('៧ ថ្ងៃចុងក្រោយ')
            ->assertSee('ទិដ្ឋភាពទូទៅនៃការលក់');
    }
}
