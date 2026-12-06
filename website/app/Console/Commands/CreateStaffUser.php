<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('staff:create-user')]
#[Description('Create an admin or cashier account')]
class CreateStaffUser extends Command
{
    public function handle(): int
    {
        $name = trim((string) $this->ask('Name'));
        $email = strtolower(trim((string) $this->ask('Email')));

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('A name and valid email address are required.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with this email already exists.');

            return self::FAILURE;
        }

        $role = $this->choice('Role', [User::ROLE_ADMIN, User::ROLE_CASHIER], User::ROLE_CASHIER);
        $password = $this->secret('Password (at least 8 characters)');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || strlen($password) < 8 || ! hash_equals($password, (string) $confirmation)) {
            $this->error('Passwords must match and contain at least 8 characters.');

            return self::FAILURE;
        }

        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->role = $role;
        $user->created_at = now()->toDateTimeString();
        $user->save();

        $this->info("Created {$role} account for {$email}.");

        return self::SUCCESS;
    }
}
