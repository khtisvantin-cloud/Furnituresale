<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_supplier_from_receive_purchase_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Add supplier')
            ->assertSee('redirect_to');

        $response = $this->post(route('suppliers.store'), [
            'redirect_to' => 'purchases.create',
            'name' => 'New Wood Supplier',
            'contact_name' => 'Sok Dara',
            'phone' => '012 345 678',
            'email' => 'sok@example.com',
        ]);

        $supplier = Supplier::query()->where('name', 'New Wood Supplier')->firstOrFail();

        $response->assertRedirect(route('purchases.create', ['supplier_id' => $supplier->id]));
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'New Wood Supplier',
            'contact_name' => 'Sok Dara',
            'phone' => '012 345 678',
            'email' => 'sok@example.com',
        ]);

        $this->get(route('purchases.create', ['supplier_id' => $supplier->id]))
            ->assertOk()
            ->assertSee('New Wood Supplier');
    }

    public function test_receiving_a_purchase_records_cost_and_increases_stock(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::create(['name' => 'Wood Supply Co.']);
        $product = Product::create([
            'name' => 'Oak Dining Chair',
            'price' => '50.00',
            'stock' => 5,
        ]);

        $this->actingAs($admin)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'reference' => 'SUP-INV-104',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => '21.50'],
            ],
        ])->assertRedirect(route('purchases.index'))
            ->assertSessionHas('success', 'Purchase #1 received and stock updated.');

        $this->assertDatabaseHas('purchases', [
            'supplier_id' => $supplier->id,
            'received_by' => $admin->id,
            'reference' => 'SUP-INV-104',
            'total_amount' => '64.50',
            'status' => 'received',
        ]);
        $this->assertDatabaseHas('purchase_items', [
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_cost' => '21.50',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'movement_type' => StockMovement::TYPE_PURCHASE,
            'quantity_delta' => 3,
            'stock_before' => 5,
            'stock_after' => 8,
            'reference_type' => 'purchase',
        ]);
        $this->assertSame(8, $product->fresh()->stock);
    }
}
