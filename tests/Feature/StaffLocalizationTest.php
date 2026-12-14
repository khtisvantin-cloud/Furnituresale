<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_accounts_page_renders_in_english_and_khmer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        User::factory()->create(['role' => User::ROLE_CASHIER, 'name' => 'Sophea Lim']);

        // English
        $this->actingAs($admin)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Staff accounts')
            ->assertSee('Register a staff account')
            ->assertSee('Full name')
            ->assertSee('Email address')
            ->assertSee('Account role')
            ->assertSee('Initial password')
            ->assertSee('Confirm password')
            ->assertSee('Create account')
            ->assertSee('Team directory')
            ->assertSee('2 accounts')
            ->assertSee('Security')
            ->assertSee('2FA (Email)')
            ->assertSee('Password');

        // Switch to Khmer
        $this->actingAs($admin)
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('គណនីបុគ្គលិក')
            ->assertSee('ចុះឈ្មោះគណនីបុគ្គលិក')
            ->assertSee('ឈ្មោះពេញ')
            ->assertSee('អាសយដ្ឋានអ៊ីមែល')
            ->assertSee('តួនាទីគណនី')
            ->assertSee('ពាក្យសម្ងាត់ដំបូង')
            ->assertSee('បញ្ជាក់ពាក្យសម្ងាត់')
            ->assertSee('បង្កើតគណនី')
            ->assertSee('បញ្ជីក្រុមការងារ')
            ->assertSee('2 គណនី')
            ->assertSee('សុវត្ថិភាព')
            ->assertSee('2FA (អ៊ីមែល)')
            ->assertSee('ពាក្យសម្ងាត់');

        // Localized flash message when creating a cashier in Khmer
        $this->actingAs($admin)
            ->post(route('staff.store'), [
                'name' => 'Dara Sok',
                'email' => 'dara@example.com',
                'role' => User::ROLE_CASHIER,
                'password' => 'a-strong-password',
                'password_confirmation' => 'a-strong-password',
            ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success', 'បានបង្កើតគណនី អ្នកគិតលុយ សម្រាប់ dara@example.com រួចរាល់។');
    }
}
