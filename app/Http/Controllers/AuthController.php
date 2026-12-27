<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Support\TotpAuthenticator;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const TWO_FACTOR_EXPIRY_MINUTES = 10;

    private const TWO_FACTOR_MAX_ATTEMPTS = 5;

    private const LOGIN_MAX_ATTEMPTS = 5;

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED_LOCALES, true), 404);

        $request->session()->put('locale', $locale);

        return back(fallback: route('login'))
            ->withCookie(cookie('furniture_locale', $locale, 60 * 24 * 365));
    }

    public function showForgotPasswordForm(Request $request): View
    {
        $role = $request->query('role');
        $returnRole = in_array($role, [User::ROLE_ADMIN, User::ROLE_CASHIER], true) ? $role : null;

        return view('auth.forgot-password', [
            'returnRole' => $returnRole,
        ]);
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        Password::sendResetLink([
            'email' => Str::lower(trim($data['email'])),
        ]);

        return back()->with('status', __('auth_ui.reset_link_sent'));
    }

    public function showPasswordResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'email' => $request->query('email'),
            'token' => $token,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $data['email'] = Str::lower(trim($data['email']));

        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ]);

                if (Schema::hasColumn($user->getTable(), 'remember_token')) {
                    $user->setRememberToken(Str::random(60));
                }

                $user->save();
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PasswordReset) {
            return redirect()->route('login')
                ->with('success', __('auth_ui.password_reset_success'));
        }

        return back()->withErrors(['email' => __($status)]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $role = $request->query('role');

        if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_CASHIER], true)) {
            if ($this->resolvePendingTwoFactorUser($request) instanceof User) {
                return redirect()->route('two-factor.challenge');
            }

            $role = User::ROLE_ADMIN;
        }

        $localDemoAccounts = [];
        if (app()->isLocal()) {
            try {
                if (Schema::hasTable('users')) {
                    $adminEmail = User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->value('email');
                    $cashierEmail = User::query()->where('role', User::ROLE_CASHIER)->orderBy('id')->value('email');

                    if (filled($adminEmail)) {
                        $localDemoAccounts[User::ROLE_ADMIN] = (string) $adminEmail;
                    }
                    if (filled($cashierEmail)) {
                        $localDemoAccounts[User::ROLE_CASHIER] = (string) $cashierEmail;
                    }
                }
            } catch (\Throwable) {
                $localDemoAccounts = [];
            }
        }

        return view('auth.login', [
            'role' => $role,
            'localDemoAccounts' => $localDemoAccounts,
        ]);
    }

    public function showRegisterForm(): View
    {
        return view('auth.register', [
            'registerRole' => User::ROLE_CASHIER,
            'requiresRegistrationKey' => false,
        ]);
    }

    public function showAdminRegisterForm(): View
    {
        return view('auth.register', [
            'registerRole' => User::ROLE_ADMIN,
            'requiresRegistrationKey' => $this->requiresAdminRegistrationKey(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $user = $this->createRegisteredUser($request, User::ROLE_CASHIER);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('auth.two_factor');

        return redirect()->route('showroom.index')
            ->with('success', __('auth_ui.register_success', ['name' => $user->name]));
    }

    public function registerAdmin(Request $request): RedirectResponse
    {
        $user = $this->createRegisteredUser($request, User::ROLE_ADMIN);

        if ($user->requiresTwoFactor()) {
            return $this->initiateTwoFactorChallenge(
                $request,
                $user,
                false,
                __('auth_ui.register_admin_two_factor_sent', [
                    'name' => $user->name,
                    'email' => $user->maskedEmail(),
                ])
            );
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('auth.two_factor');

        return redirect()->route('showroom.index')
            ->with('success', __('auth_ui.register_admin_success', ['name' => $user->name]));
    }

    private function createRegisteredUser(Request $request, string $role): User
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        $configuredKey = $this->configuredAdminRegistrationKey();
        if ($role === User::ROLE_ADMIN && $configuredKey !== null) {
            $rules['registration_key'] = ['required', 'string'];
        }

        $data = $request->validate($rules);

        if (
            $role === User::ROLE_ADMIN
            && $configuredKey !== null
            && ! hash_equals($configuredKey, (string) ($data['registration_key'] ?? ''))
        ) {
            throw ValidationException::withMessages([
                'registration_key' => __('auth_ui.validation_admin_key_invalid'),
            ]);
        }

        $user = new User;
        $user->name = trim($data['name']);
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = $role;

        if (Schema::hasColumn($user->getTable(), 'two_factor_enabled')) {
            $user->two_factor_enabled = $role === User::ROLE_ADMIN;
        }

        if (Schema::hasColumn($user->getTable(), 'created_at')) {
            $user->created_at = now()->toDateTimeString();
        }

        $user->save();

        return $user;
    }

    private function requiresAdminRegistrationKey(): bool
    {
        return $this->configuredAdminRegistrationKey() !== null;
    }

    private function configuredAdminRegistrationKey(): ?string
    {
        $configured = config('auth.admin_registration_key');

        if (! is_string($configured)) {
            return null;
        }

        $trimmed = trim($configured);

        return $trimmed === '' ? null : $trimmed;
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_CASHIER])],
        ]);
        $credentials['email'] = Str::lower(trim($credentials['email']));

        $throttleKey = $this->loginThrottleKey($credentials['email'], (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('auth_ui.throttle_lockout', ['seconds' => $seconds]),
            ]);
        }

        $remember = $request->boolean('remember')
            && Schema::hasColumn((new User)->getTable(), 'remember_token');

        $user = User::query()->where('email', $credentials['email'])->first();

        if (
            ! $user instanceof User
            || ! $user->hasRole($credentials['role'])
            || ! Hash::check($credentials['password'], $user->password)
        ) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => __('auth_ui.invalid_credentials'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => Hash::make($credentials['password'])])->save();
        }

        if ($user->requiresTwoFactor()) {
            return $this->initiateTwoFactorChallenge($request, $user, $remember);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget('auth.two_factor');

        return redirect()->intended(route('showroom.index'))
            ->with('success', __('auth_ui.login_success', [
                'name' => $user->name,
                'role' => $this->localizedRoleLabel($user),
            ]));
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $role = $request->query('role');
        $selectedRole = in_array($role, [User::ROLE_ADMIN, User::ROLE_CASHIER], true)
            ? $role
            : User::ROLE_ADMIN;

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));

        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('login', ['role' => $selectedRole])
                ->with('error', __('auth_ui.google_not_configured'));
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_role', $selectedRole);
        Cache::put('google_oauth:'.$state, [
            'role' => $selectedRole,
        ], now()->addMinutes(10));

        $redirectUri = $this->googleRedirectUri();

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $sessionRole = (string) $request->session()->pull('google_oauth_role', '');
        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        $cachedPayload = $state !== '' ? Cache::pull('google_oauth:'.$state) : null;
        $selectedRole = is_array($cachedPayload)
            ? (string) ($cachedPayload['role'] ?? User::ROLE_ADMIN)
            : ($sessionRole !== '' ? $sessionRole : User::ROLE_ADMIN);

        if (! in_array($selectedRole, [User::ROLE_ADMIN, User::ROLE_CASHIER], true)) {
            $selectedRole = User::ROLE_ADMIN;
        }

        $stateValid = $state !== '' && (
            ($expectedState !== '' && hash_equals($expectedState, $state))
            || is_array($cachedPayload)
        );

        if ($request->filled('error') || $code === '' || ! $stateValid) {
            logger()->warning('Google OAuth callback rejected', [
                'error' => $request->query('error'),
                'error_description' => $request->query('error_description'),
                'has_code' => $code !== '',
                'has_session_state' => $expectedState !== '',
                'has_cache_state' => is_array($cachedPayload),
                'host' => $request->getHost(),
            ]);

            return redirect()->route('login', ['role' => $selectedRole])
                ->with('error', __('auth_ui.google_auth_cancelled'));
        }

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));

        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('login', ['role' => $selectedRole])
                ->with('error', __('auth_ui.google_not_configured'));
        }

        try {
            $tokenResponse = $this->googleHttpClient()
                ->asForm()
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => $this->googleRedirectUri(),
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                ]);

            if (! $tokenResponse->successful()) {
                logger()->error('Google OAuth token exchange failed', [
                    'status' => $tokenResponse->status(),
                    'body' => $tokenResponse->body(),
                ]);

                return redirect()->route('login', ['role' => $selectedRole])
                    ->with('error', __('auth_ui.google_auth_failed'));
            }

            $accessToken = (string) $tokenResponse->json('access_token', '');
            if ($accessToken === '') {
                logger()->error('Google OAuth token response missing access_token');

                return redirect()->route('login', ['role' => $selectedRole])
                    ->with('error', __('auth_ui.google_auth_failed'));
            }

            $profileResponse = $this->googleHttpClient()
                ->withToken($accessToken)
                ->timeout(15)
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if (! $profileResponse->successful()) {
                logger()->error('Google OAuth userinfo request failed', [
                    'status' => $profileResponse->status(),
                    'body' => $profileResponse->body(),
                ]);

                return redirect()->route('login', ['role' => $selectedRole])
                    ->with('error', __('auth_ui.google_auth_failed'));
            }

            $profile = $profileResponse->json();
            $email = Str::lower(trim((string) ($profile['email'] ?? '')));
            $emailVerified = (bool) ($profile['email_verified'] ?? false);

            if ($email === '' || ! $emailVerified) {
                logger()->warning('Google OAuth profile missing verified email', [
                    'has_email' => $email !== '',
                    'email_verified' => $emailVerified,
                ]);

                return redirect()->route('login', ['role' => $selectedRole])
                    ->with('error', __('auth_ui.google_auth_failed'));
            }
        } catch (\Throwable $e) {
            logger()->error('Google OAuth exception', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('login', ['role' => $selectedRole])
                ->with('error', __('auth_ui.google_auth_failed'));
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user instanceof User || ! $user->hasRole($selectedRole)) {
            $roleLabel = $selectedRole === User::ROLE_ADMIN
                ? __('auth_ui.role_admin')
                : __('auth_ui.role_cashier');

            return redirect()->route('login', ['role' => $selectedRole])
                ->with('error', __('auth_ui.google_account_not_found', [
                    'role' => $roleLabel,
                    'email' => $email,
                ]));
        }

        if ($user->requiresTwoFactor()) {
            return $this->initiateTwoFactorChallenge($request, $user, true);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->forget('auth.two_factor');

        return redirect()->intended(route('showroom.index'))
            ->with('success', __('auth_ui.login_success', [
                'name' => $user->name,
                'role' => $this->localizedRoleLabel($user),
            ]));
    }

    private function googleHttpClient(): \Illuminate\Http\Client\PendingRequest
    {
        $caInfo = trim((string) ini_get('curl.cainfo'));
        $caFile = trim((string) ini_get('openssl.cafile'));

        if (($caInfo !== '' && is_file($caInfo)) || ($caFile !== '' && is_file($caFile))) {
            return Http::withOptions(['verify' => true]);
        }

        if (app()->isLocal()) {
            $localBundle = PHP_BINARY ? dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem' : '';
            if ($localBundle !== '' && is_file($localBundle)) {
                return Http::withOptions(['verify' => $localBundle]);
            }

            return Http::withOptions(['verify' => false]);
        }

        return Http::withOptions(['verify' => true]);
    }

    private function googleRedirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect'));

        if ($configured === '') {
            return route('auth.google.callback');
        }

        return Str::startsWith($configured, ['http://', 'https://'])
            ? $configured
            : url($configured);
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        $user = $this->resolvePendingTwoFactorUser($request);

        if (! $user instanceof User) {
            $request->session()->forget('auth.two_factor');

            return redirect()->route('login', ['role' => User::ROLE_ADMIN])
                ->with('error', __('auth_ui.two_factor_expired_session'));
        }

        return view('auth.two-factor-challenge', [
            'maskedEmail' => $user->maskedEmail(),
            'hasTotp' => $user->hasConfirmedTotp(),
            'showLocalLogHint' => app()->environment('local') && config('mail.default') === 'log',
        ]);
    }

    public function verifyTwoFactor(Request $request, TotpAuthenticator $totp): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $challenge = $request->session()->get('auth.two_factor');
        $user = $this->resolvePendingTwoFactorUser($request);

        if (! is_array($challenge) || ! $user instanceof User) {
            $request->session()->forget('auth.two_factor');

            return redirect()->route('login', ['role' => User::ROLE_ADMIN])
                ->with('error', __('auth_ui.two_factor_expired_session'));
        }

        $normalizedCode = strtoupper(preg_replace('/\s+/', '', trim($data['code'])) ?? '');

        if (! $this->matchesSecondFactor($user, $challenge, $normalizedCode, $totp)) {
            $attempts = ((int) ($challenge['attempts'] ?? 0)) + 1;

            if ($attempts >= self::TWO_FACTOR_MAX_ATTEMPTS) {
                $this->clearStoredTwoFactorOtp($user);
                $request->session()->forget('auth.two_factor');

                return redirect()->route('login', ['role' => User::ROLE_ADMIN])
                    ->with('error', __('auth_ui.two_factor_max_attempts'));
            }

            $challenge['attempts'] = $attempts;
            $request->session()->put('auth.two_factor', $challenge);

            throw ValidationException::withMessages([
                'code' => __('auth_ui.two_factor_invalid_code'),
            ]);
        }

        $remember = (bool) ($challenge['remember'] ?? false)
            && Schema::hasColumn($user->getTable(), 'remember_token');

        $this->clearStoredTwoFactorOtp($user);
        $request->session()->forget('auth.two_factor');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('showroom.index'))
            ->with('success', __('auth_ui.login_success', [
                'name' => $user->name,
                'role' => $this->localizedRoleLabel($user),
            ]));
    }

    public function resendTwoFactorCode(Request $request): RedirectResponse
    {
        $challenge = $request->session()->get('auth.two_factor');
        $user = $this->resolvePendingTwoFactorUser($request, checkExpiry: false);

        if (! is_array($challenge) || ! $user instanceof User) {
            $request->session()->forget('auth.two_factor');

            return redirect()->route('login', ['role' => User::ROLE_ADMIN])
                ->with('error', __('auth_ui.two_factor_expired_session'));
        }

        $codeHash = $this->issueEmailOtp($user);
        $challenge['expires_at'] = now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES)->getTimestamp();
        $challenge['attempts'] = 0;
        $challenge['code_hash'] = $codeHash;
        $request->session()->put('auth.two_factor', $challenge);

        return redirect()->route('two-factor.challenge')
            ->with('status', __('auth_ui.two_factor_code_resent', ['email' => $user->maskedEmail()]));
    }

    public function cancelTwoFactor(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingTwoFactorUser($request, checkExpiry: false);

        if ($user instanceof User) {
            $this->clearStoredTwoFactorOtp($user);
        }

        $request->session()->forget('auth.two_factor');

        return redirect()->route('login', ['role' => User::ROLE_ADMIN]);
    }

    public function staffIndex(Request $request, TotpAuthenticator $totp): View
    {
        $admin = $request->user();
        $pendingSecret = $request->session()->get('auth.pending_totp_secret');
        $provisioningUri = null;

        if (is_string($pendingSecret) && $pendingSecret !== '' && $admin instanceof User) {
            $provisioningUri = $totp->provisioningUri(
                (string) config('app.name', 'FurnitureStore'),
                $admin->email,
                $pendingSecret
            );
        }

        $columns = ['id', 'name', 'email', 'role'];

        if (Schema::hasColumn((new User)->getTable(), 'two_factor_confirmed_at')) {
            $columns[] = 'two_factor_confirmed_at';
        }

        if (Schema::hasColumn((new User)->getTable(), 'avatar')) {
            $columns[] = 'avatar';
        }

        if (Schema::hasColumn((new User)->getTable(), 'phone')) {
            $columns[] = 'phone';
        }

        return view('staff.index', [
            'users' => User::query()
                ->select($columns)
                ->orderByDesc('id')
                ->paginate(20),
            'pendingTotpSecret' => $pendingSecret,
            'provisioningUri' => $provisioningUri,
        ]);
    }

    public function setupTotp(Request $request, TotpAuthenticator $totp): RedirectResponse
    {
        $secret = $totp->generateSecret();
        $request->session()->put('auth.pending_totp_secret', $secret);

        return redirect()->route('staff.index')->withFragment('two-factor-security');
    }

    public function confirmTotp(Request $request, TotpAuthenticator $totp): RedirectResponse
    {
        $data = $request->validate([
            'totp_code' => ['required', 'string', 'digits:6'],
        ]);

        $secret = $request->session()->get('auth.pending_totp_secret');

        if (! is_string($secret) || $secret === '') {
            return redirect()->route('staff.index')
                ->withErrors(['totp_code' => __('auth_ui.two_factor_expired_session')]);
        }

        if (! $totp->verify($secret, $data['totp_code'])) {
            throw ValidationException::withMessages([
                'totp_code' => __('auth_ui.two_factor_invalid_code'),
            ]);
        }

        /** @var User $admin */
        $admin = $request->user();
        $recoveryCodes = $totp->generateRecoveryCodes();

        $admin->forceFill([
            'two_factor_enabled' => true,
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('auth.pending_totp_secret');

        return redirect()->route('staff.index')
            ->with('success', __('auth_ui.two_factor_totp_enabled_success'))
            ->with('fresh_recovery_codes', $recoveryCodes);
    }

    public function regenerateRecoveryCodes(Request $request, TotpAuthenticator $totp): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        if (! $admin->hasConfirmedTotp()) {
            return redirect()->route('staff.index');
        }

        $recoveryCodes = $totp->generateRecoveryCodes();
        $admin->forceFill([
            'two_factor_recovery_codes' => $recoveryCodes,
        ])->save();

        return redirect()->route('staff.index')
            ->with('success', __('auth_ui.two_factor_recovery_regenerated'))
            ->with('fresh_recovery_codes', $recoveryCodes);
    }

    public function disableTotp(Request $request): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        if (Schema::hasColumn($admin->getTable(), 'two_factor_secret')) {
            $admin->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        }

        $request->session()->forget('auth.pending_totp_secret');

        return redirect()->route('staff.index')
            ->with('success', __('auth_ui.two_factor_totp_disabled_success'));
    }

    public function staffStore(Request $request): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_CASHIER])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = new User;
        $user->name = trim($data['name']);
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = $data['role'];

        if (Schema::hasColumn($user->getTable(), 'two_factor_enabled')) {
            $user->two_factor_enabled = $data['role'] === User::ROLE_ADMIN;
        }

        if (Schema::hasColumn($user->getTable(), 'created_at')) {
            $user->created_at = now()->toDateTimeString();
        }

        $user->save();

        $roleLabel = $user->role === User::ROLE_ADMIN
            ? __('dashboard.staff_role_admin')
            : __('dashboard.staff_role_cashier');

        return redirect()->route('staff.index')
            ->with('success', __('dashboard.staff_created_success', [
                'role' => $roleLabel,
                'email' => $user->email,
            ]));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $locale = $request->session()->get('locale');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (is_string($locale) && in_array($locale, SetLocale::SUPPORTED_LOCALES, true)) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->route('login')
            ->with('success', __('auth_ui.logout_success'));
    }

    private function initiateTwoFactorChallenge(
        Request $request,
        User $user,
        bool $remember,
        ?string $statusMessage = null
    ): RedirectResponse {
        $codeHash = $this->issueEmailOtp($user);

        $request->session()->migrate(true);
        $request->session()->put('auth.two_factor', [
            'user_id' => $user->id,
            'remember' => $remember,
            'expires_at' => now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES)->getTimestamp(),
            'attempts' => 0,
            'code_hash' => $codeHash,
        ]);

        return redirect()->route('two-factor.challenge')
            ->with('status', $statusMessage ?? __('auth_ui.two_factor_code_sent', ['email' => $user->maskedEmail()]));
    }

    private function issueEmailOtp(User $user): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codeHash = Hash::make($code);

        if (
            Schema::hasColumn($user->getTable(), 'two_factor_code')
            && Schema::hasColumn($user->getTable(), 'two_factor_expires_at')
        ) {
            $user->forceFill([
                'two_factor_code' => $codeHash,
                'two_factor_expires_at' => now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES),
            ])->save();
        }

        $user->notify(new TwoFactorCodeNotification($code, self::TWO_FACTOR_EXPIRY_MINUTES));

        return $codeHash;
    }

    /**
     * @param  array<string, mixed>  $challenge
     */
    private function matchesSecondFactor(
        User $user,
        array $challenge,
        string $normalizedCode,
        TotpAuthenticator $totp
    ): bool {
        if (preg_match('/^\d{6}$/', $normalizedCode)) {
            $storedHash = Schema::hasColumn($user->getTable(), 'two_factor_code')
                ? $user->two_factor_code
                : ($challenge['code_hash'] ?? null);

            $dbNotExpired = ! Schema::hasColumn($user->getTable(), 'two_factor_expires_at')
                || ($user->two_factor_expires_at !== null && $user->two_factor_expires_at->isFuture());

            if (is_string($storedHash) && $storedHash !== '' && $dbNotExpired && Hash::check($normalizedCode, $storedHash)) {
                return true;
            }

            if ($user->hasConfirmedTotp() && $totp->verify((string) $user->two_factor_secret, $normalizedCode)) {
                return true;
            }
        }

        if ($user->hasConfirmedTotp() && is_array($user->two_factor_recovery_codes)) {
            foreach ($user->two_factor_recovery_codes as $index => $recoveryCode) {
                if (is_string($recoveryCode) && hash_equals(strtoupper($recoveryCode), $normalizedCode)) {
                    $remaining = $user->two_factor_recovery_codes;
                    unset($remaining[$index]);
                    $user->forceFill([
                        'two_factor_recovery_codes' => array_values($remaining),
                    ])->save();

                    return true;
                }
            }
        }

        return false;
    }

    private function resolvePendingTwoFactorUser(Request $request, bool $checkExpiry = true): ?User
    {
        $challenge = $request->session()->get('auth.two_factor');

        if (! is_array($challenge) || ! isset($challenge['user_id'], $challenge['expires_at'])) {
            return null;
        }

        if ($checkExpiry && now()->getTimestamp() > (int) $challenge['expires_at']) {
            return null;
        }

        $user = User::query()->find($challenge['user_id']);

        if (! $user instanceof User || ! $user->isAdmin()) {
            return null;
        }

        return $user;
    }

    private function clearStoredTwoFactorOtp(User $user): void
    {
        if (
            Schema::hasColumn($user->getTable(), 'two_factor_code')
            && Schema::hasColumn($user->getTable(), 'two_factor_expires_at')
        ) {
            $user->forceFill([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
            ])->save();
        }
    }

    private function loginThrottleKey(string $email, string $ip): string
    {
        return 'login:'.Str::transliterate($email.'|'.$ip);
    }

    private function localizedRoleLabel(User $user): string
    {
        return $user->isAdmin()
            ? __('auth_ui.role_admin')
            : __('auth_ui.role_cashier');
    }
}
