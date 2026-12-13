<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_page_displays_kpi_cards_category_filter_and_stock_meters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $chairs = Category::create(['name' => 'Chairs']);
        $tables = Category::create(['name' => 'Tables']);

        Product::create([
            'name' => 'Oak Lounge Chair',
            'sku' => 'FS-CHR-101',
            'category_id' => $chairs->id,
            'price' => 180.00,
            'stock' => 12,
            'reorder_level' => 4,
        ]);

        Product::create([
            'name' => 'Walnut Side Table',
            'sku' => 'FS-TBL-202',
            'category_id' => $tables->id,
            'price' => 240.00,
            'stock' => 3,
            'reorder_level' => 5,
        ]);

        Product::create([
            'name' => 'Teak Patio Bench',
            'sku' => 'FS-TBL-203',
            'category_id' => $tables->id,
            'price' => 410.00,
            'stock' => 0,
            'reorder_level' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('showroom.inventory'))
            ->assertOk()
            ->assertViewHas('inventoryKpis', [
                'total_products' => 3,
                'total_units' => 15,
                'in_stock_count' => 1,
                'low_stock_count' => 1,
                'out_of_stock_count' => 1,
            ])
            ->assertSee('inv-kpi-card', false)
            ->assertSee('inv-stock-meter', false)
            ->assertSee('inv-category-pill', false)
            ->assertSee('inv-status-in', false)
            ->assertSee('inv-status-low', false)
            ->assertSee('inv-status-out', false)
            ->assertSee('btn-inv-adjust', false)
            ->assertSee(route('reports.export'), false)
            ->assertSee(route('stock-movements.index'), false);

        // Filter by category_id
        $this->actingAs($admin)
            ->get(route('showroom.inventory', ['category_id' => $chairs->id]))
            ->assertOk()
            ->assertSee('Oak Lounge Chair')
            ->assertDontSee('Walnut Side Table')
            ->assertDontSee('Teak Patio Bench');

        // Filter by stock_status
        $this->actingAs($admin)
            ->get(route('showroom.inventory', ['stock_status' => 'out_of_stock']))
            ->assertOk()
            ->assertSee('Teak Patio Bench')
            ->assertDontSee('Oak Lounge Chair')
            ->assertDontSee('Walnut Side Table');
    }

    public function test_inventory_page_renders_khmer_translations(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sofas = Category::create(['name' => 'Sofa']);

        Product::create([
            'name' => 'Emerald Velvet Sofa',
            'category_id' => $sofas->id,
            'price' => 650.00,
            'stock' => 2,
            'reorder_level' => 4,
        ]);

        $this->actingAs($admin)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('showroom.inventory'))
            ->assertOk()
            ->assertSee('ស្តុកទំនិញ')
            ->assertSee('ទំនិញទាំងអស់')
            ->assertSee('មានក្នុងស្តុក')
            ->assertSee('ស្តុកជិតអស់')
            ->assertSee('អស់ពីស្តុក')
            ->assertSee('ទាញយក Excel')
            ->assertSee('កែសម្រួលស្តុក');
    }
}
