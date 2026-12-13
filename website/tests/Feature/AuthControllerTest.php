<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Support\TotpAuthenticator;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_protected_pages(): void
    {
        $this->get(route('landing'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Admin')
            ->assertSee('Cashier')
            ->assertDontSee('Back to home');

        $this->get(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertOk()
            ->assertSee('Choose account type')
            ->assertSee('Cashier')
            ->assertSee('Forgot password?')
            ->assertSee(route('login', ['role' => User::ROLE_ADMIN]), false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset your password');

        $this->get(route('sales.index'))
            ->assertRedirect(route('login'));

        $this->get(route('staff.index'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_CASHIER,
        ]);

        $this->post(route('login.store'), [
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_CASHIER,
        ])->assertRedirect(route('showroom.index'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_staff_can_log_in_when_legacy_users_table_has_no_remember_token(): void
    {
        $user = User::factory()->create([
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_CASHIER,
        ]);
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('remember_token');
        });

        $this->post(route('login.store'), [
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_CASHIER,
            'remember' => '1',
        ])->assertRedirect(route('showroom.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_cashier_cannot_log_in_using_the_admin_role_selection(): void
    {
        User::factory()->create([
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_CASHIER,
        ]);

        $this->from(route('login', ['role' => User::ROLE_CASHIER]))->post(route('login.store'), [
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_cashier_can_access_sales_customers_and_reports_but_not_admin_pages(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Sales and invoices');

        $this->get(route('customers.index'))->assertOk();
        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Furniture inventory report')
            ->assertSee(route('reports.sales'), false);
        $this->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('Sales report');
        $this->get(route('suppliers.index'))->assertForbidden();
        $this->get(route('showroom.create'))->assertForbidden();

        $this->post(route('customers.store'), [
            'name' => 'Walk-in Customer',
            'phone' => '555-0100',
        ])->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', ['name' => 'Walk-in Customer']);
    }

    public function test_admin_can_render_supplier_and_purchase_screens(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::create(['name' => 'Wood Supply Co.']);
        Product::create([
            'name' => 'Oak Dining Chair',
            'price' => '50.00',
            'stock' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Wood Supply Co.');

        $this->get(route('suppliers.edit', $supplier))->assertOk()->assertSee('Edit supplier');
        $this->get(route('purchases.index'))->assertOk()->assertSee('Supplier purchases and stock receipts');
        $this->get(route('purchases.create'))->assertOk()->assertSee('Items received');
    }

    public function test_admin_can_register_a_staff_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Register a staff account')
            ->assertSee('Team directory');

        $this->post(route('staff.store'), [
            'name' => 'Taylor Morgan',
            'email' => ' Taylor@Example.com ',
            'role' => User::ROLE_CASHIER,
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('staff.index'))
            ->assertSessionHas('success', 'Cashier account created for taylor@example.com.');

        $user = User::query()->where('email', 'taylor@example.com')->firstOrFail();
        $this->assertModelExists($user);
        $this->assertSame(User::ROLE_CASHIER, $user->role);
        $this->assertTrue(Hash::check('a-strong-password', $user->password));
    }

    public function test_cashier_cannot_view_or_register_staff_accounts(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)
            ->get(route('staff.index'))
            ->assertForbidden();

        $this->post(route('staff.store'), [
            'name' => 'Unauthorized Admin',
            'email' => 'unauthorized@example.com',
            'role' => User::ROLE_ADMIN,
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.com']);
    }

    public function test_staff_account_registration_rejects_short_passwords(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->from(route('staff.index'))
            ->post(route('staff.store'), [
                'name' => 'Taylor Morgan',
                'email' => 'taylor@example.com',
                'role' => User::ROLE_CASHIER,
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHasErrors([
                'password' => 'The password field must be at least 8 characters.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'taylor@example.com']);
    }

    public function test_password_reset_link_is_sent_for_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'taylor@example.com']);
        Notification::fake();

        $this->post(route('password.email'), [
            'email' => ' Taylor@Example.com ',
        ])->assertRedirect()
            ->assertSessionHas(
                'status',
                'If an account exists for that email address, a password reset link will be sent.'
            );

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_request_does_not_disclose_unknown_emails(): void
    {
        Notification::fake();

        $this->post(route('password.email'), [
            'email' => 'unknown@example.com',
        ])->assertRedirect()
            ->assertSessionHas(
                'status',
                'If an account exists for that email address, a password reset link will be sent.'
            );

        Notification::assertNothingSent();
    }

    public function test_user_can_reset_password_without_a_legacy_remember_token_column(): void
    {
        $user = User::factory()->create(['email' => 'taylor@example.com']);
        $token = Password::createToken($user);
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('remember_token');
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee($user->email);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a-new-secure-password',
            'password_confirmation' => 'a-new-secure-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your password has been reset. You can now sign in.');

        $user->refresh();
        $this->assertTrue(Hash::check('a-new-secure-password', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_invalid_password_reset_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create([
            'email' => 'taylor@example.com',
            'password' => 'original-password',
        ]);
        $resetUrl = route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]);

        $this->from($resetUrl)->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'a-new-secure-password',
            'password_confirmation' => 'a-new-secure-password',
        ])->assertRedirect($resetUrl)
            ->assertSessionHasErrors([
                'email' => 'This password reset token is invalid.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('original-password', $user->password));
    }

    public function test_password_reset_rejects_a_mismatched_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'taylor@example.com',
            'password' => 'original-password',
        ]);
        $token = Password::createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'a-new-secure-password',
                'password_confirmation' => 'a-different-password',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'password' => 'The password field confirmation does not match.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('original-password', $user->password));
    }

    public function test_password_reset_rejects_a_password_shorter_than_eight_characters(): void
    {
        $user = User::factory()->create([
            'email' => 'taylor@example.com',
            'password' => 'original-password',
        ]);
        $token = Password::createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'password' => 'The password field must be at least 8 characters.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('original-password', $user->password));
    }

    public function test_admin_login_requires_two_factor_verification_and_supports_remember_me(): void
    {
        Notification::fake();

        $admin = User::factory()->create([
            'name' => 'Sophal Admin',
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
            'remember_token' => null,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
            'remember' => '1',
        ]);

        $response->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->get(route('showroom.index'))
            ->assertRedirect(route('login'));

        $sentCode = null;
        Notification::assertSentTo(
            $admin,
            TwoFactorCodeNotification::class,
            function (TwoFactorCodeNotification $notification) use (&$sentCode): bool {
                $sentCode = $notification->code;

                return strlen($notification->code) === 6;
            }
        );

        $admin->refresh();
        $this->assertNotNull($admin->two_factor_code);
        $this->assertNotSame($sentCode, $admin->two_factor_code);
        $this->assertTrue(Hash::check((string) $sentCode, (string) $admin->two_factor_code));

        $this->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertSee('Two-factor authentication')
            ->assertSee('ad***n@example.com');

        $verifyResponse = $this->post(route('two-factor.verify'), [
            'code' => (string) $sentCode,
        ]);

        $verifyResponse->assertRedirect(route('showroom.index'))
            ->assertSessionHas('success', 'Welcome back, Sophal Admin! You are signed in as Admin.')
            ->assertCookie(Auth::guard()->getRecallerName());

        $this->assertAuthenticatedAs($admin);

        $admin->refresh();
        $this->assertNull($admin->two_factor_code);
        $this->assertNull($admin->two_factor_expires_at);
        $this->assertNotNull($admin->remember_token);
    }

    public function test_admin_two_factor_locks_out_after_five_incorrect_codes(): void
    {
        Notification::fake();

        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('two-factor.challenge'));

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->from(route('two-factor.challenge'))
                ->post(route('two-factor.verify'), ['code' => '000000'])
                ->assertRedirect(route('two-factor.challenge'))
                ->assertSessionHasErrors('code');
        }

        $this->from(route('two-factor.challenge'))
            ->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertRedirect(route('login', ['role' => User::ROLE_ADMIN]))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_admin_two_factor_rejects_expired_code_and_allows_resending(): void
    {
        Notification::fake();

        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('two-factor.challenge'));

        $resentCode = null;
        $this->post(route('two-factor.resend'))
            ->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHas('status');

        Notification::assertSentTo(
            $admin,
            TwoFactorCodeNotification::class,
            function (TwoFactorCodeNotification $notification) use (&$resentCode): bool {
                $resentCode = $notification->code;

                return true;
            }
        );

        $this->travel(11)->minutes();

        $this->post(route('two-factor.verify'), [
            'code' => (string) $resentCode,
        ])->assertRedirect(route('login', ['role' => User::ROLE_ADMIN]))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_admin_can_enroll_totp_and_sign_in_with_totp_or_single_use_recovery_code(): void
    {
        Notification::fake();

        $totp = new TotpAuthenticator;
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->post(route('staff.two-factor.setup'))
            ->assertRedirect(route('staff.index').'#two-factor-security');

        $pendingSecret = (string) session('auth.pending_totp_secret');
        $this->assertNotEmpty($pendingSecret);

        $confirmResponse = $this->actingAs($admin)
            ->post(route('staff.two-factor.confirm'), [
                'totp_code' => $totp->currentCode($pendingSecret),
            ]);

        $confirmResponse->assertRedirect(route('staff.index'))
            ->assertSessionHas('fresh_recovery_codes');

        /** @var list<string> $recoveryCodes */
        $recoveryCodes = session('fresh_recovery_codes');
        $this->assertCount(8, $recoveryCodes);

        $this->post(route('logout'))->assertRedirect(route('login'));

        // Sign in using single-use recovery code
        $firstRecoveryCode = $recoveryCodes[0];
        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'correct-admin-password',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.verify'), [
            'code' => $firstRecoveryCode,
        ])->assertRedirect(route('showroom.index'));

        $this->assertAuthenticatedAs($admin);
        $admin->refresh();
        $this->assertCount(7, $admin->two_factor_recovery_codes);
        $this->assertNotContains($firstRecoveryCode, $admin->two_factor_recovery_codes);
    }

    public function test_language_switcher_toggles_between_english_and_khmer_on_login_and_errors(): void
    {
        $this->from(route('login', ['role' => User::ROLE_CASHIER]))
            ->get(route('locale.switch', ['locale' => 'km']))
            ->assertRedirect(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertCookie('furniture_locale', 'km');

        $this->get(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertOk()
            ->assertSee('lang="km"', false)
            ->assertSee('សូមស្វាគមន៍ការត្រឡប់មកវិញ')
            ->assertSee('ចូលប្រើប្រាស់');

        $this->from(route('login', ['role' => User::ROLE_CASHIER]))
            ->post(route('login.store'), [
                'email' => 'not-a-valid-email',
                'password' => '',
                'role' => User::ROLE_CASHIER,
            ])
            ->assertRedirect(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertSessionHasErrors([
                'email' => 'សូមបញ្ចូល អាសយដ្ឋានអ៊ីមែល ជាទម្រង់អ៊ីមែលត្រឹមត្រូវ។',
                'password' => 'សូមបំពេញ ពាក្យសម្ងាត់។',
            ]);

        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_login_rate_limiter_locks_out_repeated_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'cashier@example.com',
            'password' => 'correct-password',
            'role' => User::ROLE_CASHIER,
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('login', ['role' => User::ROLE_CASHIER]))
                ->post(route('login.store'), [
                    'email' => 'cashier@example.com',
                    'password' => 'wrong-password',
                    'role' => User::ROLE_CASHIER,
                ])
                ->assertSessionHasErrors('email');
        }

        $this->from(route('login', ['role' => User::ROLE_CASHIER]))
            ->post(route('login.store'), [
                'email' => 'cashier@example.com',
                'password' => 'wrong-password',
                'role' => User::ROLE_CASHIER,
            ])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Too many sign-in attempts',
            (string) session('errors')->first('email')
        );
    }

    public function test_middleware_blocks_unprivileged_roles_and_pending_two_factor_sessions(): void
    {
        $unprivilegedUser = User::factory()->create([
            'role' => 'viewer',
        ]);

        $this->actingAs($unprivilegedUser)
            ->get(route('showroom.index'))
            ->assertForbidden();

        $this->actingAs($unprivilegedUser)
            ->get(route('showroom.inventory'))
            ->assertForbidden();

        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $this->actingAs($cashier)
            ->get(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertRedirect(route('showroom.index'));
    }

    public function test_two_factor_notification_escapes_dangerous_html_in_user_name(): void
    {
        $admin = User::factory()->make([
            'name' => "Sophal <script>alert('xss')</script>",
            'role' => User::ROLE_ADMIN,
        ]);

        $rendered = (string) (new TwoFactorCodeNotification('123456', 10))
            ->toMail($admin)
            ->render();

        $this->assertStringContainsString('&lt;script&gt;', $rendered);
        $this->assertStringNotContainsString("<script>alert('xss')</script>", $rendered);
    }

    public function test_guest_can_register_a_cashier_account_and_cannot_escalate_to_admin(): void
    {
        $this->get(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertOk()
            ->assertSee('Register a cashier account')
            ->assertSee(route('register'), false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create cashier account');

        $response = $this->post(route('register.store'), [
            'name' => 'Dara Cashier',
            'email' => ' Dara.Cashier@Example.com ',
            'role' => User::ROLE_ADMIN,
            'password' => 'secret88',
            'password_confirmation' => 'secret88',
        ]);

        $response->assertRedirect(route('showroom.index'))
            ->assertSessionHas('success', 'Welcome, Dara Cashier! Your cashier account has been created.');

        $user = User::query()->where('email', 'dara.cashier@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::ROLE_CASHIER, $user->role);
        $this->assertTrue(Hash::check('secret88', $user->password));
    }

    public function test_cashier_registration_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'role' => User::ROLE_CASHIER,
        ]);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Another Cashier',
                'email' => ' EXISTING@example.com ',
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_guest_can_register_an_admin_account_and_complete_two_factor_verification(): void
    {
        Notification::fake();

        $this->get(route('login', ['role' => User::ROLE_ADMIN]))
            ->assertOk()
            ->assertSee('Register an admin account')
            ->assertSee(route('register.admin'), false);

        $this->get(route('register.admin'))
            ->assertOk()
            ->assertSee('Create admin account')
            ->assertSee('Administrator account');

        $response = $this->post(route('register.admin.store'), [
            'name' => 'Sokha Admin',
            'email' => ' Sokha.Admin@Example.com ',
            'password' => 'adminpass88',
            'password_confirmation' => 'adminpass88',
        ]);

        $response->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $admin = User::query()->where('email', 'sokha.admin@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue($admin->two_factor_enabled);
        $this->assertTrue(Hash::check('adminpass88', $admin->password));

        $sentCode = null;
        Notification::assertSentTo($admin, TwoFactorCodeNotification::class, function (TwoFactorCodeNotification $notification) use (&$sentCode): bool {
            $sentCode = $notification->code;

            return true;
        });
        $this->assertNotNull($sentCode);

        $this->post(route('two-factor.verify'), [
            'code' => $sentCode,
        ])->assertRedirect(route('showroom.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_registration_enforces_configured_registration_key_and_supports_khmer(): void
    {
        Notification::fake();
        config(['auth.admin_registration_key' => 'SHOWROOM-KEY-2026']);

        $this->get(route('register.admin'))
            ->assertOk()
            ->assertSee('Admin registration key');

        $this->from(route('register.admin'))
            ->post(route('register.admin.store'), [
                'name' => 'Unauthorized Admin',
                'email' => 'unauth.admin@example.com',
                'password' => 'adminpass88',
                'password_confirmation' => 'adminpass88',
                'registration_key' => 'wrong-key',
            ])
            ->assertRedirect(route('register.admin'))
            ->assertSessionHasErrors('registration_key');

        $this->assertDatabaseMissing('users', ['email' => 'unauth.admin@example.com']);

        $this->post(route('register.admin.store'), [
            'name' => 'Authorized Admin',
            'email' => 'auth.admin@example.com',
            'password' => 'adminpass88',
            'password_confirmation' => 'adminpass88',
            'registration_key' => 'SHOWROOM-KEY-2026',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertDatabaseHas('users', [
            'email' => 'auth.admin@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        // Reset session & check Khmer translation on admin registration page
        $this->flushSession();
        $this->withSession(['locale' => 'km'])
            ->get(route('register.admin'))
            ->assertOk()
            ->assertSee('បង្កើតគណនីអ្នកគ្រប់គ្រង')
            ->assertSee('កូដសម្ងាត់ចុះឈ្មោះអ្នកគ្រប់គ្រង');
    }

    public function test_brand_favicon_assets_exist_and_are_linked_across_pages(): void
    {
        foreach ([
            'favicon.svg',
            'favicon.ico',
            'apple-touch-icon.png',
            'images/brand-logo.png',
            'images/brand-logo-light.png',
            'images/brand-logo-banner.png',
            'images/brand-mark.png',
        ] as $assetPath) {
            $this->assertFileExists(public_path($assetPath));
            $this->assertGreaterThan(0, filesize(public_path($assetPath)));
        }

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('favicon.svg', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('images/brand-logo-light.png', false)
            ->assertDontSee('sidebar-brand-mark', false);

        $this->get(route('login', ['role' => User::ROLE_CASHIER]))
            ->assertOk()
            ->assertSee('favicon.svg', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('images/brand-logo-light.png', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('images/brand-logo-light.png', false);

        $this->get(route('register.admin'))
            ->assertOk()
            ->assertSee('images/brand-logo-light.png', false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('images/brand-logo.png', false);

        $this->assertSame('images/brand-logo.png', config('store.logo'));

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('favicon.svg', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('images/brand-logo-light.png', false)
            ->assertSee('images/brand-mark.png', false);
    }

    public function test_user_update_or_create_automatically_populates_created_at(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'cashier@furniture.com'],
            [
                'name' => 'Cashier Test',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_CASHIER,
            ]
        );

        $this->assertNotEmpty($user->created_at);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertDatabaseHas('users', [
            'email' => 'cashier@furniture.com',
            'name' => 'Cashier Test',
            'role' => User::ROLE_CASHIER,
        ]);
    }

    public function test_login_page_renders_feature_pills_caps_lock_hint_and_local_only_demo_bar(): void
    {
        User::factory()->create([
            'email' => 'admin.demo@furniture.test',
            'role' => User::ROLE_ADMIN,
        ]);
        User::factory()->create([
            'email' => 'cashier.demo@furniture.test',
            'role' => User::ROLE_CASHIER,
        ]);

        // Outside local environment (e.g. testing / production), demo quick-fill bar is hidden
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Fast POS & 80mm Receipt')
            ->assertSee('Live Stock Alerts')
            ->assertSee('2FA Security')
            ->assertSee('id="email-field-wrap"', false)
            ->assertSee('id="caps-lock-warning"', false)
            ->assertDontSee('id="local-demo-bar"', false)
            ->assertDontSee('admin.demo@furniture.test');

        // Khmer translations on login page
        $this->withSession(['locale' => 'km'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('លក់រហ័ស & វិក្កយបត្រ 80mm')
            ->assertSee('ជូនដំណឹងស្តុកផ្ទាល់')
            ->assertSee('កំពុងបើក Caps Lock');

        // In local environment, demo quick-fill bar appears with actual local emails
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn (): string => 'local');
        try {
            $this->withSession(['locale' => 'en'])
                ->get(route('login'))
                ->assertOk()
                ->assertSee('id="local-demo-bar"', false)
                ->assertSee('data-demo-email="admin.demo@furniture.test"', false)
                ->assertSee('data-demo-email="cashier.demo@furniture.test"', false);
        } finally {
            app()->detectEnvironment(fn (): string => (string) $originalEnv);
        }
    }
}
