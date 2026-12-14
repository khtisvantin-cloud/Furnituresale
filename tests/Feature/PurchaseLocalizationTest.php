<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchases_pages_render_in_english_and_khmer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::create(['name' => 'Angkor Wood Supply']);
        $product = Product::create([
            'name' => 'Teak Coffee Table',
            'price' => '120.00',
            'stock' => 4,
        ]);

        // English index + create
        $this->actingAs($admin)
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('Purchases')
            ->assertSee('Supplier purchases and stock receipts')
            ->assertSee('Receive purchase')
            ->assertSee('Date received')
            ->assertSee('Total cost')
            ->assertSee('Received by');

        $this->actingAs($admin)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Receive Purchase')
            ->assertSee('Items received')
            ->assertSee('Select a product')
            ->assertSee('Unit cost (USD)')
            ->assertSee('Add another item')
            ->assertSee('Receipt details')
            ->assertSee('Supplier invoice / reference');

        // Switch to Khmer
        $this->actingAs($admin)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('ការទិញចូល')
            ->assertSee('ការទិញចូលពីអ្នកផ្គត់ផ្គង់ និងការទទួលស្តុក')
            ->assertSee('ទទួលទិញចូល')
            ->assertSee('លេខបង្កាន់ដៃ')
            ->assertSee('កាលបរិច្ឆេទទទួល')
            ->assertSee('អ្នកផ្គត់ផ្គង់')
            ->assertSee('ថ្លៃដើមសរុប')
            ->assertSee('ទទួលដោយ')
            ->assertSee('មិនទាន់មានការទិញចូលនៅឡើយទេ។');

        $this->actingAs($admin)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('ទទួលទិញចូល')
            ->assertSee('មុខទំនិញដែលទទួលបាន')
            ->assertSee('ជ្រើសរើសទំនិញ')
            ->assertSee('ស្តុកបច្ចុប្បន្ន៖ 4')
            ->assertSee('តម្លៃដើមក្នុងមួយឯកតា (USD)')
            ->assertSee('បន្ថែមទំនិញមួយទៀត')
            ->assertSee('ព័ត៌មានលម្អិតបង្កាន់ដៃ')
            ->assertSee('វិក្កយបត្រអ្នកផ្គត់ផ្គង់ / លេខយោង')
            ->assertSee('បន្ថែមអ្នកផ្គត់ផ្គង់')
            ->assertSee('បោះបង់');

        // Localized flash message on store
        $this->actingAs($admin)
            ->post(route('purchases.store'), [
                'supplier_id' => $supplier->id,
                'reference' => 'INV-KH-01',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'unit_cost' => '80.00'],
                ],
            ])
            ->assertRedirect(route('purchases.index'))
            ->assertSessionHas('success', 'បានទទួលការទិញចូលលេខ #1 និងបានធ្វើបច្ចុប្បន្នភាពស្តុករួចរាល់។');
    }
}
