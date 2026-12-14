<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_page_renders_in_english_and_khmer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::create([
            'name' => 'Sofa',
            'description' => 'Living room sofas',
            'image' => '',
        ]);

        // English
        $this->actingAs($admin)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Add category')
            ->assertSee('Category name')
            ->assertSee('Save category')
            ->assertSee('Description')
            ->assertSee('Products')
            ->assertSee('Actions')
            ->assertSee('Edit')
            ->assertSee('Delete');

        // Khmer
        $this->actingAs($admin)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('ប្រភេទទំនិញ')
            ->assertSee('បន្ថែមប្រភេទទំនិញ')
            ->assertSee('ឈ្មោះប្រភេទទំនិញ')
            ->assertSee('ការពិពណ៌នា')
            ->assertSee('រក្សាទុកប្រភេទទំនិញ')
            ->assertSee('បញ្ជីប្រភេទទំនិញ')
            ->assertSee('សកម្មភាព')
            ->assertSee('កែប្រែ')
            ->assertSee('លុប');

        $this->actingAs($admin)
            ->get(route('categories.edit', $category))
            ->assertOk()
            ->assertSee('កែប្រែប្រភេទទំនិញ')
            ->assertSee('ធ្វើបច្ចុប្បន្នភាពប្រភេទ')
            ->assertSee('បោះបង់');

        $this->actingAs($admin)
            ->post(route('categories.store'), [
                'name' => 'Lamp',
                'description' => 'Floor lamps',
            ])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success', 'បានបង្កើតប្រភេទទំនិញដោយជោគជ័យ!');
    }
}
