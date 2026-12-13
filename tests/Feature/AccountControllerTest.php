<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_pending_two_factor_session_cannot_access_account_routes(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->put(route('account.update'), [])->assertRedirect(route('login'));
        $this->put(route('account.password.update'), [])->assertRedirect(route('login'));

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'two_factor_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->withSession([
                'auth.two_factor' => [
                    'user_id' => $admin->id,
                    'remember' => false,
                    'expires_at' => now()->addMinutes(5)->getTimestamp(),
                    'attempts' => 0,
                ],
            ])
            ->get(route('account.edit'))
            ->assertRedirect(route('two-factor.challenge'));
    }

    public function test_authenticated_user_can_view_account_page_in_english_and_khmer(): void
    {
        $cashier = User::factory()->create([
            'name' => 'Sophea Sok',
            'email' => 'sophea@example.com',
            'role' => User::ROLE_CASHIER,
        ]);

        $this->actingAs($cashier)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Account & Profile')
            ->assertSee('Sophea Sok')
            ->assertSee('sophea@example.com')
            ->assertSee('Save profile')
            ->assertSee('Update password');

        $this->withSession(['locale' => 'km'])
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('គណនី និងប្រវត្តិរូប')
            ->assertSee('រក្សាទុកប្រវត្តិរូប')
            ->assertSee('ធ្វើបច្ចុប្បន្នភាពពាក្យសម្ងាត់');
    }

    public function test_user_can_update_profile_upload_replace_and_remove_avatar(): void
    {
        Storage::fake('public');

        $cashier = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old.cashier@example.com',
            'role' => User::ROLE_CASHIER,
        ]);

        $firstPhoto = UploadedFile::fake()->image('avatar-one.png', 300, 300);

        $this->actingAs($cashier)
            ->put(route('account.update'), [
                'name' => '  Updated Cashier  ',
                'email' => '  UPDATED.Cashier@Example.COM ',
                'phone' => '  012 345 678  ',
                'role' => User::ROLE_ADMIN, // Must be ignored
                'avatar' => $firstPhoto,
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $cashier->refresh();

        $this->assertSame('Updated Cashier', $cashier->name);
        $this->assertSame('updated.cashier@example.com', $cashier->email);
        $this->assertSame('012 345 678', $cashier->phone);
        $this->assertSame(User::ROLE_CASHIER, $cashier->role);
        $this->assertNotNull($cashier->avatar);
        $this->assertStringStartsWith('avatars/', $cashier->avatar);
        Storage::disk('public')->assertExists($cashier->avatar);

        $firstStoredPath = $cashier->avatar;

        $this->get(route('account.edit'))
            ->assertOk()
            ->assertSee('012 345 678')
            ->assertSee('avatarDropzone', false)
            ->assertSee('pwStrengthBox', false)
            ->assertSee($cashier->avatarUrl(), false);

        $this->get(route('showroom.index'))
            ->assertOk()
            ->assertSee($cashier->avatarUrl(), false);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('012 345 678')
            ->assertSee($cashier->avatarUrl(), false);

        $this->actingAs($cashier);

        // Replace profile photo with a new image and verify previous file is deleted
        $secondPhoto = UploadedFile::fake()->image('avatar-two.jpg', 300, 300);

        $this->put(route('account.update'), [
            'name' => 'Updated Cashier',
            'email' => 'updated.cashier@example.com',
            'avatar' => $secondPhoto,
        ])->assertRedirect(route('account.edit'));

        $cashier->refresh();
        $this->assertNotSame($firstStoredPath, $cashier->avatar);
        Storage::disk('public')->assertMissing($firstStoredPath);
        Storage::disk('public')->assertExists($cashier->avatar);

        $secondStoredPath = $cashier->avatar;

        // Remove profile photo cleanly
        $this->put(route('account.update'), [
            'name' => 'Updated Cashier',
            'email' => 'updated.cashier@example.com',
            'remove_avatar' => '1',
        ])->assertRedirect(route('account.edit'));

        $cashier->refresh();
        $this->assertNull($cashier->avatar);
        Storage::disk('public')->assertMissing($secondStoredPath);
    }

    public function test_profile_update_validates_email_uniqueness_and_image_constraints(): void
    {
        Storage::fake('public');

        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create([
            'name' => 'Dara Chan',
            'email' => 'dara@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($user)
            ->from(route('account.edit'))
            ->put(route('account.update'), [
                'name' => 'Dara Chan',
                'email' => 'taken@example.com',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasErrors('email');

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->from(route('account.edit'))
            ->put(route('account.update'), [
                'name' => 'Dara Chan',
                'email' => 'dara@example.com',
                'avatar' => $invalidFile,
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasErrors('avatar');

        $oversizedImage = UploadedFile::fake()->image('huge.png')->size(3000);

        $this->from(route('account.edit'))
            ->put(route('account.update'), [
                'name' => 'Dara Chan',
                'email' => 'dara@example.com',
                'avatar' => $oversizedImage,
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasErrors('avatar');
    }

    public function test_user_can_update_password_only_with_valid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password-123',
            'role' => User::ROLE_CASHIER,
        ]);

        $this->actingAs($user)
            ->from(route('account.edit'))
            ->put(route('account.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-456',
                'password_confirmation' => 'new-password-456',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('old-password-123', $user->password));

        $this->from(route('account.edit'))
            ->put(route('account.password.update'), [
                'current_password' => 'old-password-123',
                'password' => 'new-password-456',
                'password_confirmation' => 'new-password-456',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-456', $user->password));
    }
}
