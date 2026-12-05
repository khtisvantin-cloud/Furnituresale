<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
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

        $abilities = $user->hasRole(User::ROLE_ADMIN)
            ? ['products:read', 'products:write', 'inventory:manage', 'sales:read', 'sales:write', 'shifts:manage', 'users:manage']
            : ['products:read', 'sales:read', 'sales:write', 'shifts:manage'];

        $tokenName = $credentials['device_name'] ?? 'furniture-api';
        $token = $user->createToken($tokenName, $abilities, now()->addHours(12));

        return response()->json([
            'success' => true,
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
