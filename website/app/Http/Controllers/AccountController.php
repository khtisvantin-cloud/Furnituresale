<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', [
            'user' => $request->user(),
            'hasAvatarColumn' => Schema::hasColumn($request->user()->getTable(), 'avatar'),
        ]);
    }

    public function update(Request $request): RedirectResponse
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
        if ($request->hasFile('avatar') && ! $hasAvatarColumn) {
            return back()
                ->withInput($request->except('avatar'))
                ->withErrors(['avatar' => __('dashboard.account_avatar_migration_required')]);
        }

        $previousAvatar = $hasAvatarColumn ? $user->avatar : null;
        $newAvatarPath = null;

        if ($hasAvatarColumn && $request->hasFile('avatar')) {
            $newAvatarPath = $this->storeAvatar($request->file('avatar'));
            $user->avatar = $newAvatarPath;
        } elseif ($hasAvatarColumn && $request->boolean('remove_avatar')) {
            $user->avatar = null;
        }

        $user->name = trim($data['name']);
        $user->email = $data['email'];

        try {
            $user->save();
        } catch (Throwable $exception) {
            if ($newAvatarPath !== null) {
                $this->deleteStoredAvatar($newAvatarPath);
            }

            throw $exception;
        }

        if ($hasAvatarColumn && $previousAvatar !== null && $previousAvatar !== $user->avatar) {
            $this->deleteStoredAvatar($previousAvatar);
        }

        return redirect()
            ->route('account.edit')
            ->with('success', __('dashboard.account_updated_success'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
        ]);

        if (Schema::hasColumn($user->getTable(), 'remember_token')) {
            $user->setRememberToken(Str::random(60));
        }

        $user->save();
        $request->session()->regenerate();

        return redirect()
            ->route('account.edit')
            ->with('success', __('dashboard.password_updated_success'));
    }

    private function storeAvatar(UploadedFile $avatar): string
    {
        $path = $avatar->store('avatars', 'public');
        if ($path === false) {
            throw new RuntimeException('Unable to store the uploaded profile photo.');
        }

        return $path;
    }

    private function deleteStoredAvatar(?string $path): void
    {
        if (! $path || str_starts_with($path, '/') || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }
}
