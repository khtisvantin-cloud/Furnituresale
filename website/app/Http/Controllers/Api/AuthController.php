<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Support\TotpAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    private const TWO_FACTOR_EXPIRY_MINUTES = 10;

    private const TWO_FACTOR_MAX_ATTEMPTS = 5;

    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $credentials['email'] = Str::lower(trim($credentials['email']));

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ], 401);
        }

        if (! $user->hasRole(User::ROLE_ADMIN, User::ROLE_CASHIER)) {
            return response()->json([
                'success' => false,
                'message' => 'This account is not authorized to use the API.',
            ], 403);
        }

        $tokenName = $credentials['device_name'] ?? 'furniture-api';

        // Require 2FA verification for Admin accounts
        if ($user->requiresTwoFactor()) {
            $otp = $this->issueApiTwoFactorOtp($user);
            $challengeToken = Str::random(64);

            Cache::put(
                $this->twoFactorCacheKey($challengeToken),
                [
                    'user_id' => $user->id,
                    'device_name' => $tokenName,
                    'attempts' => 0,
                    'code_hash' => $otp['hash'],
                    'expires_at' => now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES)->getTimestamp(),
                ],
                now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES)
            );

            $payload = [
                'success' => true,
                'requires_two_factor' => true,
                'message' => 'A 6-digit verification code has been sent to '.$user->maskedEmail().'.',
                'challenge_token' => $challengeToken,
                'masked_email' => $user->maskedEmail(),
                'expires_in_minutes' => self::TWO_FACTOR_EXPIRY_MINUTES,
                'has_totp' => $user->hasConfirmedTotp(),
            ];

            if (app()->isLocal()) {
                $payload['debug_code'] = $otp['code'];
            }

            return response()->json($payload);
        }

        return $this->issueTokenResponse($user, $tokenName);
    }

    public function verifyTwoFactor(Request $request, TotpAuthenticator $totp): JsonResponse
    {
        $data = $request->validate([
            'challenge_token' => ['required', 'string', 'max:128'],
            'code' => ['required', 'string', 'max:32'],
        ]);

        $cacheKey = $this->twoFactorCacheKey($data['challenge_token']);
        $challenge = Cache::get($cacheKey);

        if (! is_array($challenge) || ! isset($challenge['user_id'], $challenge['expires_at'])) {
            return response()->json([
                'success' => false,
                'message' => 'Verification session expired. Please sign in again.',
            ], 401);
        }

        if (now()->getTimestamp() > (int) $challenge['expires_at']) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => 'Verification code has expired. Please sign in again.',
            ], 401);
        }

        $user = User::query()->find($challenge['user_id']);
        if (! $user instanceof User || ! $user->isAdmin()) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => 'Invalid verification session.',
            ], 401);
        }

        $normalizedCode = strtoupper(preg_replace('/\s+/', '', trim($data['code'])) ?? '');

        if (! $this->matchesSecondFactor($user, $challenge, $normalizedCode, $totp)) {
            $attempts = ((int) ($challenge['attempts'] ?? 0)) + 1;
            if ($attempts >= self::TWO_FACTOR_MAX_ATTEMPTS) {
                $this->clearStoredTwoFactorOtp($user);
                Cache::forget($cacheKey);

                return response()->json([
                    'success' => false,
                    'message' => 'Too many invalid attempts. Please sign in again.',
                ], 429);
            }

            $challenge['attempts'] = $attempts;
            Cache::put($cacheKey, $challenge, now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES));

            return response()->json([
                'success' => false,
                'message' => 'Invalid verification code.',
                'errors' => [
                    'code' => ['The provided 2FA code is invalid or expired.'],
                ],
            ], 422);
        }

        $this->clearStoredTwoFactorOtp($user);
        Cache::forget($cacheKey);

        return $this->issueTokenResponse($user, (string) ($challenge['device_name'] ?? 'furniture-api'));
    }

    public function resendTwoFactor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'challenge_token' => ['required', 'string', 'max:128'],
        ]);

        $cacheKey = $this->twoFactorCacheKey($data['challenge_token']);
        $challenge = Cache::get($cacheKey);

        if (! is_array($challenge) || ! isset($challenge['user_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Verification session expired. Please sign in again.',
            ], 401);
        }

        $user = User::query()->find($challenge['user_id']);
        if (! $user instanceof User || ! $user->isAdmin()) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => 'Invalid verification session.',
            ], 401);
        }

        $otp = $this->issueApiTwoFactorOtp($user);
        $challenge['attempts'] = 0;
        $challenge['code_hash'] = $otp['hash'];
        $challenge['expires_at'] = now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES)->getTimestamp();
        Cache::put($cacheKey, $challenge, now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES));

        $payload = [
            'success' => true,
            'requires_two_factor' => true,
            'message' => 'A new verification code has been sent to '.$user->maskedEmail().'.',
            'challenge_token' => $data['challenge_token'],
            'masked_email' => $user->maskedEmail(),
            'expires_in_minutes' => self::TWO_FACTOR_EXPIRY_MINUTES,
        ];

        if (app()->isLocal()) {
            $payload['debug_code'] = $otp['code'];
        }

        return response()->json($payload);
    }

    private function issueTokenResponse(User $user, string $tokenName): JsonResponse
    {
        $abilities = $user->hasRole(User::ROLE_ADMIN)
            ? ['products:read', 'products:write', 'inventory:manage', 'sales:read', 'sales:write', 'shifts:manage', 'users:manage']
            : ['products:read', 'sales:read', 'sales:write', 'shifts:manage'];

        $token = $user->createToken($tokenName, $abilities, now()->addHours(12));

        return response()->json([
            'success' => true,
            'requires_two_factor' => false,
            'message' => 'Login successful',
            'token_type' => 'Bearer',
            'token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
            'abilities' => $abilities,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'avatar_url' => $user->avatarUrl(),
            ],
        ]);
    }

    /**
     * @return array{code: string, hash: string}
     */
    private function issueApiTwoFactorOtp(User $user): array
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = Hash::make($code);

        if (
            Schema::hasColumn($user->getTable(), 'two_factor_code')
            && Schema::hasColumn($user->getTable(), 'two_factor_expires_at')
        ) {
            $user->forceFill([
                'two_factor_code' => $hash,
                'two_factor_expires_at' => now()->addMinutes(self::TWO_FACTOR_EXPIRY_MINUTES),
            ])->save();
        }

        try {
            $user->notify(new TwoFactorCodeNotification($code, self::TWO_FACTOR_EXPIRY_MINUTES));
        } catch (\Throwable) {
            // Allow local environments without SMTP to continue
        }

        return ['code' => $code, 'hash' => $hash];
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

    private function twoFactorCacheKey(string $challengeToken): string
    {
        return 'api_two_factor:'.hash('sha256', $challengeToken);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Authenticated user profile',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'avatar_url' => $user->avatarUrl(),
            ],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => Str::lower(trim($request->input('email'))),
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $hasAvatarColumn = Schema::hasColumn($user->getTable(), 'avatar');
        $previousAvatar = $hasAvatarColumn ? $user->avatar : null;

        if ($hasAvatarColumn && $request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            if ($path !== false) {
                $user->avatar = $path;
            }
        } elseif ($hasAvatarColumn && $request->boolean('remove_avatar')) {
            $user->avatar = null;
        }

        $user->name = trim($data['name']);
        $user->email = $data['email'];
        $user->save();

        if ($hasAvatarColumn && $previousAvatar !== null && $previousAvatar !== $user->avatar) {
            if (! str_starts_with($previousAvatar, '/') && ! str_starts_with($previousAvatar, 'http://') && ! str_starts_with($previousAvatar, 'https://')) {
                Storage::disk('public')->delete($previousAvatar);
            }
        }

        $fresh = $user->fresh();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'id' => $fresh->id,
                'name' => $fresh->name,
                'email' => $fresh->email,
                'role' => $fresh->role,
                'avatar_url' => $fresh->avatarUrl(),
            ],
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The current password is incorrect.',
                'errors' => [
                    'current_password' => ['The current password is incorrect.'],
                ],
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(null, 204);
    }
}
