<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_suppliers_page_renders_in_english_and_khmer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::create([
            'name' => 'Angkor Wood Supply',
            'contact_name' => 'Sokha Meas',
            'phone' => '012 345 678',
            'email' => 'wood@example.com',
            'address' => 'Phnom Penh',
        ]);

        // English
        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Suppliers')
            ->assertSee('Add supplier')
            ->assertSee('Company name')
            ->assertSee('Contact person')
            ->assertSee('Phone')
            ->assertSee('Email')
            ->assertSee('Address')
            ->assertSee('Notes')
            ->assertSee('Supplier directory')
            ->assertSee('Purchases')
            ->assertSee('Actions')
            ->assertSee('Edit');

        // Khmer
        $this->actingAs($admin)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('អ្នកផ្គត់ផ្គង់')
            ->assertSee('បន្ថែមអ្នកផ្គត់ផ្គង់')
            ->assertSee('ឈ្មោះក្រុមហ៊ុន')
            ->assertSee('អ្នកទំនាក់ទំនង')
            ->assertSee('លេខទូរស័ព្ទ')
            ->assertSee('អ៊ីមែល')
            ->assertSee('អាសយដ្ឋាន')
            ->assertSee('កំណត់ចំណាំ')
            ->assertSee('បញ្ជីអ្នកផ្គត់ផ្គង់')
            ->assertSee('ការទិញចូល')
            ->assertSee('សកម្មភាព')
            ->assertSee('កែប្រែ');

        $this->actingAs($admin)
            ->get(route('suppliers.edit', $supplier))
            ->assertOk()
            ->assertSee('កែប្រែអ្នកផ្គត់ផ្គង់')
            ->assertSee('រក្សាទុកការផ្លាស់ប្តូរ')
            ->assertSee('បោះបង់');

        $this->actingAs($admin)
            ->post(route('suppliers.store'), [
                'name' => 'Mekong Craft Co.',
                'phone' => '099 888 777',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success', 'បានរក្សាទុកអ្នកផ្គត់ផ្គង់ដោយជោគជ័យ។');

        $this->actingAs($admin)
            ->put(route('suppliers.update', $supplier), [
                'name' => 'Angkor Wood Supply Updated',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success', 'បានកែប្រែអ្នកផ្គត់ផ្គង់ដោយជោគជ័យ។');
    }
}
