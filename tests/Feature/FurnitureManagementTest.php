<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FurnitureManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_inventory_show_saved_products(): void
    {
        $this->signInAsAdmin();

        $category = Category::create(['name' => 'Chairs']);
        Product::create([
            'name' => 'Dining Chair',
            'category_id' => $category->id,
            'price' => 49.99,
            'stock' => 4,
        ]);

        $this->get(route('showroom.index'))
            ->assertOk()
            ->assertViewHas('totalProducts', 1)
            ->assertViewHas('lowStockCount', 1)
            ->assertSee('Dining Chair');

        $this->get(route('showroom.inventory'))
            ->assertOk()
            ->assertSee('Dining Chair')
            ->assertSee('Alert at')
            ->assertSee('Low stock');
    }

    public function test_products_can_be_filtered_by_category_and_price_range(): void
    {
        $this->signInAsAdmin();

        $chairs = Category::create(['name' => 'Chairs']);
        $tables = Category::create(['name' => 'Tables']);
        Product::create([
            'name' => 'Mid-priced chair',
            'category_id' => $chairs->id,
            'price' => 80,
            'stock' => 10,
        ]);
        Product::create([
            'name' => 'Expensive chair',
            'category_id' => $chairs->id,
            'price' => 150,
            'stock' => 10,
        ]);
        Product::create([
            'name' => 'Mid-priced table',
            'category_id' => $tables->id,
            'price' => 90,
            'stock' => 10,
        ]);

        $this->get(route('showroom.index', [
            'category_id' => $chairs->id,
            'price_min' => 70,
            'price_max' => 100,
        ]))
            ->assertOk()
            ->assertViewHas(
                'products',
                fn ($products): bool => $products->count() === 1
                    && $products->first()->name === 'Mid-priced chair'
            )
            ->assertSee('name="category_id"', false)
            ->assertSee('name="price_min"', false)
            ->assertSee('name="price_max"', false)
            ->assertDontSee('Expensive chair')
            ->assertDontSee('Mid-priced table');
    }

    public function test_products_can_be_filtered_by_stock_status(): void
    {
        $this->signInAsAdmin();

        Product::create([
            'name' => 'Low stock chair',
            'price' => 80,
            'stock' => 4,
            'reorder_level' => 4,
        ]);
        Product::create([
            'name' => 'Unavailable chair',
            'price' => 90,
            'stock' => 0,
            'reorder_level' => 5,
        ]);
        Product::create([
            'name' => 'Available chair',
            'price' => 100,
            'stock' => 8,
            'reorder_level' => 4,
        ]);

        $this->get(route('showroom.index', ['stock_status' => 'low_stock']))
            ->assertOk()
            ->assertViewHas(
                'products',
                fn ($products): bool => $products->count() === 1
                    && $products->first()->name === 'Low stock chair'
            );
        $this->get(route('showroom.index', ['stock_status' => 'out_of_stock']))
            ->assertOk()
            ->assertViewHas(
                'products',
                fn ($products): bool => $products->count() === 1
                    && $products->first()->name === 'Unavailable chair'
            );
        $this->get(route('showroom.index', ['stock_status' => 'in_stock']))
            ->assertOk()
            ->assertViewHas(
                'products',
                fn ($products): bool => $products->count() === 1
                    && $products->first()->name === 'Available chair'
            );
    }

    public function test_price_range_filter_rejects_a_maximum_below_the_minimum(): void
    {
        $this->signInAsAdmin();

        $this->from(route('showroom.index'))
            ->get(route('showroom.index', ['price_min' => 100, 'price_max' => 50]))
            ->assertRedirect(route('showroom.index'))
            ->assertSessionHasErrors([
                'price_max' => 'The maximum price must be greater than or equal to the minimum price.',
            ]);
    }

    public function test_invalid_category_and_stock_status_filters_are_rejected(): void
    {
        $this->signInAsAdmin();

        $this->from(route('showroom.index'))
            ->get(route('showroom.index', [
                'category_id' => 99999,
                'stock_status' => 'unexpected',
            ]))
            ->assertRedirect(route('showroom.index'))
            ->assertSessionHasErrors([
                'category_id' => 'The selected category id is invalid.',
                'stock_status' => 'The selected stock status is invalid.',
            ]);
    }

    public function test_cashier_dashboard_shows_own_sales_and_payment_actions(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 17)->setTime(12, 0));

        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $category = Category::create(['name' => 'Chairs']);
        $dashboardProduct = Product::create([
            'name' => 'Oak Dining Chair',
            'barcode' => 'CHAIR-001',
            'category_id' => $category->id,
            'price' => '49.99',
            'stock' => 8,
        ]);
        Product::create([
            'name' => 'Office Desk',
            'price' => '120.00',
            'stock' => 3,
        ]);

        $pendingSale = Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Cashier One Customer',
            'total_amount' => '100.00',
            'amount_paid' => '25.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'partial',
            'created_at' => now(),
        ]);
        OrderPayment::create([
            'order_id' => $pendingSale->id,
            'received_by' => $cashier->id,
            'amount' => '25.00',
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);
        Order::create([
            'user_id' => $cashier->id,
            'customer_name' => 'Yesterday Customer',
            'total_amount' => '50.00',
            'amount_paid' => '50.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_at' => now()->subDay(),
        ]);
        Order::create([
            'user_id' => $otherCashier->id,
            'customer_name' => 'Other Cashier Customer',
            'total_amount' => '500.00',
            'amount_paid' => '0.00',
            'shipping_address' => 'In-store pickup',
            'payment_method' => 'cash',
            'status' => 'unpaid',
            'created_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertViewIs('cashier.dashboard')
            ->assertViewHas('todaySalesCount', 1)
            ->assertViewHas('todaySalesTotal', fn ($total): bool => (float) $total === 100.0)
            ->assertViewHas('todayPaymentsReceived', 25.0)
            ->assertViewHas('monthSalesCount', 2)
            ->assertViewHas('monthSalesTotal', fn ($total): bool => (float) $total === 150.0)
            ->assertViewHas('monthPaymentsReceived', 25.0)
            ->assertViewHas('pendingPaymentsCount', 1)
            ->assertViewHas('pendingBalance', 75.0)
            ->assertViewHas('lowStockCount', 1)
            ->assertSee('Products')
            ->assertSee('Oak Dining Chair')
            ->assertSee('Chairs')
            ->assertSee('$49.99')
            ->assertSee('Low-stock products (1)')
            ->assertSee('Office Desk')
            ->assertSee('3 left')
            ->assertSee('This month')
            ->assertSee('Payments collected (net) this month')
            ->assertSee(route('showroom.inventory'), false)
            ->assertSee(route('sales.create', ['product_id' => $dashboardProduct->id]), false)
            ->assertSee('Sell')
            ->assertSee('Cashier One Customer')
            ->assertSee('Process payment')
            ->assertDontSee('Other Cashier Customer');

        $this->get(route('showroom.index', ['search' => 'Chair']))
            ->assertOk()
            ->assertSee('Oak Dining Chair')
            ->assertViewHas(
                'products',
                fn ($products): bool => $products->count() === 1
                    && $products->first()->name === 'Oak Dining Chair'
            );

        $this->get(route('showroom.index', ['search' => 'CHAIR-001']))
            ->assertOk()
            ->assertViewHas(
                'products',
                fn ($products): bool => $products->count() === 1
                    && $products->first()->id === $dashboardProduct->id
            );

        $this->get(route('showroom.index', ['stock_status' => 'in_stock']))
            ->assertOk()
            ->assertViewIs('cashier.dashboard')
            ->assertViewHas(
                'products',
                fn ($products): bool => $products->count() === 1
                    && $products->first()->id === $dashboardProduct->id
            );

        $this->get(route('sales.show', $pendingSale))
            ->assertOk()
            ->assertSee('Record a payment')
            ->assertSee(route('sales.payments.store', $pendingSale), false);
    }

    public function test_products_can_be_created_with_a_category_and_searched(): void
    {
        $this->signInAsAdmin();

        $category = Category::create(['name' => 'Tables']);

        $this->post(route('showroom.store'), [
            'name' => 'Oak Dining Table',
            'barcode' => 'TABLE-001',
            'category_id' => $category->id,
            'price' => '325.50',
            'stock' => 8,
            'reorder_level' => 6,
        ])
            ->assertRedirect(route('showroom.index'))
            ->assertSessionHas('success', 'Product added successfully.');

        $this->assertDatabaseHas('products', [
            'name' => 'Oak Dining Table',
            'barcode' => 'TABLE-001',
            'category_id' => $category->id,
            'price' => '325.50',
            'stock' => 8,
            'reorder_level' => 6,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_name' => 'Oak Dining Table',
            'user_id' => auth()->id(),
            'movement_type' => StockMovement::TYPE_INITIAL_STOCK,
            'quantity_delta' => 8,
            'stock_before' => 0,
            'stock_after' => 8,
        ]);

        $this->get(route('showroom.index', ['search' => 'Oak']))
            ->assertOk()
            ->assertSee('Oak Dining Table');
        $this->get(route('showroom.index', ['search' => 'TABLE-001']))
            ->assertOk()
            ->assertSee('Oak Dining Table');
    }

    public function test_admin_stock_adjustment_requires_a_reason_and_records_the_change(): void
    {
        $this->signInAsAdmin();
        $admin = auth()->user();
        $product = Product::create([
            'name' => 'Oak Dining Table',
            'price' => '325.50',
            'stock' => 8,
        ]);

        $this->from(route('showroom.edit', $product->id))
            ->put(route('showroom.update', $product->id), [
                'name' => $product->name,
                'category_id' => null,
                'price' => $product->price,
                'stock' => 7,
                'reorder_level' => 5,
            ])
            ->assertRedirect(route('showroom.edit', $product->id))
            ->assertSessionHasErrors([
                'stock_adjustment_reason' => 'Please explain why the stock quantity is changing.',
            ]);

        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->put(route('showroom.update', $product->id), [
            'name' => $product->name,
            'category_id' => null,
            'price' => $product->price,
            'stock' => 5,
            'reorder_level' => 5,
            'stock_adjustment_reason' => 'Two items damaged.',
        ])->assertRedirect(route('showroom.index'));

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'movement_type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity_delta' => -3,
            'stock_before' => 8,
            'stock_after' => 5,
            'reason' => 'Two items damaged.',
        ]);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_cashier_can_view_filtered_stock_movement_history(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $movement = StockMovement::factory()->create();
        StockMovement::factory()->create();

        $this->actingAs($cashier)
            ->get(route('stock-movements.index', [
                'product_id' => $movement->product_id,
                'movement_type' => StockMovement::TYPE_OPENING_BALANCE,
            ]))
            ->assertOk()
            ->assertSee('Stock movement history')
            ->assertSee($movement->product_name)
            ->assertSee($movement->user_name)
            ->assertSee('+5')
            ->assertSee('Opening balance')
            ->assertViewHas('movements', fn ($movements): bool => $movements->count() === 1);
    }

    public function test_deleting_a_product_preserves_its_stock_removal_in_history(): void
    {
        $this->signInAsAdmin();
        $product = Product::create([
            'name' => 'Removed product',
            'price' => '50.00',
            'stock' => 4,
        ]);

        $this->delete(route('showroom.destroy', $product->id))
            ->assertRedirect(route('showroom.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => null,
            'product_name' => 'Removed product',
            'movement_type' => StockMovement::TYPE_PRODUCT_DELETED,
            'quantity_delta' => -4,
            'stock_before' => 4,
            'stock_after' => 0,
        ]);

        $this->get(route('stock-movements.index'))
            ->assertOk()
            ->assertSee('Removed product')
            ->assertSee('Removed from catalog');
    }

    public function test_duplicate_product_barcodes_are_rejected(): void
    {
        $this->signInAsAdmin();
        Product::create([
            'name' => 'Existing chair',
            'barcode' => 'CHAIR-001',
            'price' => '50.00',
            'stock' => 3,
        ]);

        $this->from(route('showroom.create'))
            ->post(route('showroom.store'), [
                'name' => 'Duplicate chair',
                'barcode' => 'CHAIR-001',
                'price' => '60.00',
                'stock' => 2,
                'reorder_level' => 5,
            ])
            ->assertRedirect(route('showroom.create'))
            ->assertSessionHasErrors('barcode');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_categories_can_be_edited(): void
    {
        $this->signInAsAdmin();

        $category = Category::create(['name' => 'Living room']);

        $this->get(route('categories.index'))->assertOk()->assertSee('Living room');
        $this->get(route('categories.edit', $category))->assertOk()->assertSee('Edit category');

        $this->put(route('categories.update', $category), [
            'name' => 'Living Room',
            'description' => 'Sofas and tables',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Living Room',
            'description' => 'Sofas and tables',
        ]);
    }

    public function test_category_can_be_created_without_optional_details(): void
    {
        $this->signInAsAdmin();

        $this->post(route('categories.store'), [
            'name' => 'Bedroom',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Bedroom',
            'description' => '',
            'image' => '',
        ]);
    }

    public function test_product_forms_render(): void
    {
        $this->signInAsAdmin();

        $product = Product::create([
            'name' => 'Bedside Table',
            'price' => 80,
            'stock' => 2,
        ]);

        $this->get(route('showroom.create'))
            ->assertOk()
            ->assertSee('Add New Furniture Product')
            ->assertSee('name="barcode"', false)
            ->assertSee('reorder_level');
        $this->get(route('showroom.edit', $product->id))
            ->assertOk()
            ->assertSee('Edit Product Information')
            ->assertSee('name="barcode"', false)
            ->assertSee('reorder_level');
    }

    public function test_product_pages_and_creation_remain_compatible_without_barcode_column(): void
    {
        $this->signInAsAdmin();
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['barcode']);
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('barcode');
        });

        try {
            $this->get(route('showroom.create'))
                ->assertOk()
                ->assertDontSee('name="barcode"', false);

            $this->post(route('showroom.store'), [
                'name' => 'Legacy table',
                'price' => '75.00',
                'stock' => 4,
                'reorder_level' => 5,
            ])->assertRedirect(route('showroom.index'));

            $this->assertDatabaseHas('products', [
                'name' => 'Legacy table',
                'stock' => 4,
            ]);

            $this->actingAs(User::factory()->create(['role' => User::ROLE_CASHIER]))
                ->get(route('sales.create'))
                ->assertOk()
                ->assertSee('Search products...')
                ->assertDontSee('press Enter to add the product');
        } finally {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('barcode', 100)->nullable()->unique();
            });
        }
    }

    public function test_per_product_reorder_levels_control_alerts_and_reject_negative_values(): void
    {
        $this->signInAsAdmin();
        $belowThresholdProduct = Product::create([
            'name' => 'Table above alert level',
            'price' => 100,
            'stock' => 4,
            'reorder_level' => 3,
        ]);
        $alertingProduct = Product::create([
            'name' => 'Chair at alert level',
            'price' => 50,
            'stock' => 4,
            'reorder_level' => 4,
        ]);

        $this->get(route('showroom.index'))
            ->assertOk()
            ->assertViewHas('lowStockCount', 1);
        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Chair at alert level')
            ->assertDontSee('Table above alert level');

        $this->from(route('showroom.edit', $alertingProduct->id))
            ->put(route('showroom.update', $alertingProduct->id), [
                'name' => $alertingProduct->name,
                'category_id' => null,
                'price' => '50.00',
                'stock' => 4,
                'reorder_level' => -1,
            ])
            ->assertRedirect(route('showroom.edit', $alertingProduct->id))
            ->assertSessionHasErrors([
                'reorder_level' => 'The reorder level field must be at least 0.',
            ]);

        $this->put(route('showroom.update', $alertingProduct->id), [
            'name' => $alertingProduct->name,
            'category_id' => null,
            'price' => '50.00',
            'stock' => 4,
            'reorder_level' => 3,
        ])->assertRedirect(route('showroom.index'));

        $this->assertDatabaseHas('products', [
            'id' => $alertingProduct->id,
            'reorder_level' => 3,
        ]);
        $this->get(route('showroom.index'))->assertViewHas('lowStockCount', 0);
    }

    public function test_inventory_and_product_forms_keep_the_default_alert_on_legacy_schema(): void
    {
        $this->signInAsAdmin();
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('reorder_level');
        });

        try {
            Product::create([
                'name' => 'Legacy chair',
                'price' => 45,
                'stock' => 4,
            ]);

            $this->get(route('showroom.index'))
                ->assertOk()
                ->assertViewHas('hasReorderLevel', false)
                ->assertViewHas('lowStockCount', 1);
            $this->get(route('showroom.index', ['stock_status' => 'low_stock']))
                ->assertOk()
                ->assertViewHas(
                    'products',
                    fn ($products): bool => $products->count() === 1
                        && $products->first()->name === 'Legacy chair'
                );
            $this->get(route('showroom.inventory'))
                ->assertOk()
                ->assertSee('default is 5 units');
            $this->get(route('reports.index'))
                ->assertOk()
                ->assertSee('Legacy chair')
                ->assertSee('default is 5 units')
                ->assertViewHas('hasReorderLevel', false)
                ->assertViewHas('summary', fn ($summary): bool => (int) $summary->low_stock_count === 1);
            $this->get(route('showroom.create'))
                ->assertOk()
                ->assertSee('default low-stock alert of 5 units')
                ->assertDontSee('name="reorder_level"');

            $this->post(route('showroom.store'), [
                'name' => 'Another legacy chair',
                'price' => '55.00',
                'stock' => 10,
            ])->assertRedirect(route('showroom.index'));

            $this->assertDatabaseHas('products', [
                'name' => 'Another legacy chair',
                'stock' => 10,
            ]);
        } finally {
            Schema::table('products', function (Blueprint $table): void {
                $table->unsignedInteger('reorder_level')->default(5);
            });
        }
    }

    public function test_report_summarizes_inventory_and_low_stock_products(): void
    {
        $this->signInAsAdmin();

        $category = Category::create(['name' => 'Dining tables']);
        Product::create([
            'name' => 'Oak Dining Table',
            'category_id' => $category->id,
            'price' => 50,
            'stock' => 3,
        ]);

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Furniture inventory report')
            ->assertSee('Export to Excel')
            ->assertSee('Print')
            ->assertSee('Inventory value')
            ->assertSee('150.00')
            ->assertSee('Dining tables')
            ->assertSee('Oak Dining Table')
            ->assertSee('3 left');
    }

    public function test_report_exports_excel_compatible_csv_and_safes_text_cells(): void
    {
        $this->signInAsAdmin();

        $category = Category::create(['name' => 'Chairs']);
        Product::create([
            'name' => '=1+1',
            'category_id' => $category->id,
            'price' => 12.5,
            'stock' => 2,
            'description' => 'Wood',
        ]);

        $this->get(route('reports.export'))
            ->assertOk()
            ->assertDownload('furniture-inventory-report.csv')
            ->assertStreamedContent(
                "\xEF\xBB\xBFProduct,Category,\"Price (USD)\",Stock,\"Inventory value (USD)\",Description\r\n'=1+1,Chairs,12.50,2,25.00,Wood\r\n"
            );
    }

    public function test_product_supports_sku_discount_details_image_fallback_sell_button_and_pagination(): void
    {
        $this->signInAsAdmin();
        $category = Category::create(['name' => 'Sofas']);

        $this->post(route('showroom.store'), [
            'name' => 'Velvet Corner Sofa',
            'sku' => 'SOFA-VEL-01',
            'barcode' => '885000111222',
            'category_id' => $category->id,
            'price' => '200.00',
            'discount_percent' => '15',
            'stock' => 12,
            'reorder_level' => 4,
            'description' => 'Solid teak frame with emerald velvet upholstery.',
        ])->assertRedirect(route('showroom.index'));

        $discountedProduct = Product::query()->where('sku', 'SOFA-VEL-01')->firstOrFail();
        $this->assertSame('170.00', $discountedProduct->effectivePrice());
        $this->assertSame('30.00', $discountedProduct->discountSavings());
        $this->assertSame('In stock', $discountedProduct->stockStatusLabel());

        // Duplicate SKU is rejected
        $this->from(route('showroom.create'))
            ->post(route('showroom.store'), [
                'name' => 'Another Sofa',
                'sku' => 'SOFA-VEL-01',
                'price' => '100.00',
                'stock' => 5,
                'reorder_level' => 2,
            ])
            ->assertRedirect(route('showroom.create'))
            ->assertSessionHasErrors('sku');

        // Discount > 100% is rejected
        $this->from(route('showroom.create'))
            ->post(route('showroom.store'), [
                'name' => 'Invalid Discount Sofa',
                'price' => '100.00',
                'discount_percent' => '120',
                'stock' => 5,
                'reorder_level' => 2,
            ])
            ->assertRedirect(route('showroom.create'))
            ->assertSessionHasErrors('discount_percent');

        // Product Details page renders full info, image fallback, SKU, barcode, discount, and Sell button
        $this->get(route('showroom.show', $discountedProduct->id))
            ->assertOk()
            ->assertSee('Velvet Corner Sofa')
            ->assertSee('SOFA-VEL-01')
            ->assertSee('885000111222')
            ->assertSee('$170.00')
            ->assertSee('$200.00')
            ->assertSee('-15% OFF')
            ->assertSee('In stock')
            ->assertSee('Solid teak frame with emerald velvet upholstery.')
            ->assertSee('aria-label="No image"', false)
            ->assertSee(route('sales.create', ['product_id' => $discountedProduct->id]), false);

        // Search by SKU & Barcode on Showroom and Inventory
        $this->get(route('showroom.index', ['search' => 'SOFA-VEL-01']))
            ->assertOk()
            ->assertSee('Velvet Corner Sofa')
            ->assertSee(route('sales.create', ['product_id' => $discountedProduct->id]), false);

        $this->get(route('showroom.inventory', ['search' => '885000111222']))
            ->assertOk()
            ->assertSee('Velvet Corner Sofa')
            ->assertSee('SOFA-VEL-01');

        // Create 11 more products to verify Bootstrap 5 pagination preserves search/filter query string
        for ($i = 1; $i <= 11; $i++) {
            Product::create([
                'name' => "Catalog Item {$i}",
                'price' => '45.00',
                'stock' => $i === 1 ? 0 : 10,
                'reorder_level' => 3,
            ]);
        }

        $this->get(route('showroom.index', ['per_page' => 10]))
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('per_page=10', false);
    }

    public function test_admin_and_cashier_dashboards_switch_between_english_and_khmer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        Product::create([
            'name' => 'Teak Dining Set',
            'price' => '180.00',
            'stock' => 10,
            'reorder_level' => 3,
        ]);

        $this->actingAs($admin)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('lang="km"', false)
            ->assertSee('ផ្ទាំងគ្រប់គ្រងបន្ទប់តាំងបង្ហាញ')
            ->assertSee('ទំនិញសរុប')
            ->assertSee('និន្នាការលក់')
            ->assertSee('ស្វែងរក និងបញ្ជីទំនិញ')
            ->assertSee('មានក្នុងស្តុក');

        $this->actingAs($cashier)
            ->withSession(['locale' => 'km'])
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('ផ្ទាំងគ្រប់គ្រងបេឡាធិការ')
            ->assertSee('ការលក់ថ្ងៃនេះ')
            ->assertSee('សង្ខេបប្រចាំខែនេះ')
            ->assertSee('ការលក់ថ្មីៗរបស់ខ្ញុំ')
            ->assertSee('ការទូទាត់ត្រូវដំណើរការ');
    }

    public function test_product_image_url_resolves_storage_and_public_paths_cleanly(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $storageProduct = Product::create([
            'name' => 'Storage Sofa',
            'price' => '100.00',
            'stock' => 4,
            'image' => 'products/sample-sofa.jpg',
        ]);
        $prefixedProduct = Product::create([
            'name' => 'Prefixed Storage Sofa',
            'price' => '100.00',
            'stock' => 4,
            'image' => '/storage/products/sample-sofa.jpg',
        ]);
        $externalProduct = Product::create([
            'name' => 'External Sofa',
            'price' => '100.00',
            'stock' => 4,
            'image' => 'https://example.com/sofa.jpg',
        ]);

        $this->assertStringEndsWith('/storage/products/sample-sofa.jpg', (string) $storageProduct->imageUrl());
        $this->assertStringEndsWith('/storage/products/sample-sofa.jpg', (string) $prefixedProduct->imageUrl());
        $this->assertSame('https://example.com/sofa.jpg', $externalProduct->imageUrl());
        $this->assertTrue(is_dir(public_path('storage')));

        $this->actingAs($admin)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('/storage/products/sample-sofa.jpg', false);
    }

    private function signInAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
    }
}
