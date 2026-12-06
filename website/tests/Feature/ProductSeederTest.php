<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_seeder_seeds_fifty_unique_products_idempotently(): void
    {
        $this->seed(ProductSeeder::class);

        $this->assertSame(50, Product::count());
        $this->assertSame(6, Category::count());
        $this->assertGreaterThan(0, Product::lowStock()->count());
        $this->assertGreaterThan(0, Product::where('stock', 0)->count());
        $this->assertGreaterThan(0, Product::where('discount_percent', '>', 0)->count());
        $this->assertGreaterThan(0, StockMovement::where('movement_type', StockMovement::TYPE_INITIAL_STOCK)->count());

        $sample = Product::where('sku', 'FS-BED-001')->firstOrFail();
        $this->assertNotNull($sample->imageUrl());
        $this->assertFileExists(public_path((string) $sample->image));

        // Running again must not duplicate any rows
        $this->seed(ProductSeeder::class);

        $this->assertSame(50, Product::count());
        $this->assertSame(6, Category::count());
    }
}
