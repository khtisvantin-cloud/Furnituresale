<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_movements_page_displays_kpis_date_filters_links_and_csv_export(): void
    {
        $admin = User::factory()->create([
            'name' => 'Vantin Khtis',
            'role' => User::ROLE_ADMIN,
        ]);

        $product = Product::create([
            'name' => 'Teak Media Console',
            'price' => 420.00,
            'stock' => 9,
        ]);

        $order = Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Walk-in customer',
            'total_amount' => 420.00,
            'amount_paid' => 420.00,
            'shipping_address' => 'Phnom Penh',
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_at' => now(),
        ]);

        $oldMovement = StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'movement_type' => StockMovement::TYPE_PURCHASE,
            'quantity_delta' => 10,
            'stock_before' => 0,
            'stock_after' => 10,
            'reason' => '=Supplier formula note',
            'reference_type' => 'purchase',
            'reference_id' => 1,
        ]);
        $oldMovement->forceFill(['created_at' => now()->subDays(5)])->save();

        StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'movement_type' => StockMovement::TYPE_SALE,
            'quantity_delta' => -1,
            'stock_before' => 10,
            'stock_after' => 9,
            'reason' => 'Stock sold on invoice #'.$order->id,
            'reference_type' => 'sale',
            'reference_id' => $order->id,
        ]);

        $this->actingAs($admin)
            ->get(route('stock-movements.index'))
            ->assertOk()
            ->assertViewHas('movementKpis', [
                'total_movements' => 2,
                'units_in' => 10,
                'units_out' => 1,
                'today_count' => 1,
            ])
            ->assertSee('sm-kpi-card', false)
            ->assertSee(route('sales.show', $order->id), false)
            ->assertSee(route('showroom.show', $product->id), false);

        // Date range filter
        $this->actingAs($admin)
            ->get(route('stock-movements.index', [
                'date_from' => today()->toDateString(),
                'date_to' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertViewHas('movementKpis', [
                'total_movements' => 1,
                'units_in' => 0,
                'units_out' => 1,
                'today_count' => 1,
            ]);

        // CSV Export respects filters & neutralizes formulas
        $exportResponse = $this->actingAs($admin)
            ->get(route('stock-movements.export', [
                'movement_type' => StockMovement::TYPE_PURCHASE,
            ]));

        $exportResponse->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $exportResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=Supplier formula note", $csv);
        $this->assertStringNotContainsString('Stock sold on invoice', $csv);

        // Khmer localization
        $this->actingAs($admin)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('stock-movements.index'))
            ->assertOk()
            ->assertSee('ប្រវត្តិចលនាស្តុក')
            ->assertSee('ចលនាសរុប')
            ->assertSee('ស្តុកចូល')
            ->assertSee('ស្តុកចេញ')
            ->assertSee('ទាញយក CSV');
    }
}
