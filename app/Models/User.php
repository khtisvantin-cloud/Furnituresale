<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\PublicMediaUrl;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'avatar', 'two_factor_enabled', 'created_at'])]
#[Hidden(['password', 'remember_token', 'two_factor_code', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_CASHIER = 'cashier';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (blank($user->created_at) && Schema::hasColumn($user->getTable(), 'created_at')) {
                $user->created_at = now()->toDateTimeString();
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'two_factor_expires_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array(strtolower((string) $this->role), $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function requiresTwoFactor(): bool
    {
        return $this->isAdmin() && ($this->two_factor_enabled ?? true);
    }

    public function hasConfirmedTotp(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function maskedEmail(): string
    {
        $parts = explode('@', (string) $this->email, 2);

        if (count($parts) !== 2) {
            return (string) $this->email;
        }

        [$local, $domain] = $parts;
        $length = mb_strlen($local);

        if ($length <= 2) {
            $maskedLocal = mb_substr($local, 0, 1).'***';
        } else {
            $maskedLocal = mb_substr($local, 0, 2).'***'.mb_substr($local, -1);
        }

        return "{$maskedLocal}@{$domain}";
    }

    /**
     * Resolve the public URL for the user's uploaded profile photo, if present.
     */
    public function avatarUrl(): ?string
    {
        return PublicMediaUrl::resolve($this->avatar ?? null);
    }

    /**
     * Derive up to two uppercase initials from the user's display name.
     */
    public function initials(): string
    {
        $initials = collect(preg_split('/\s+/', trim((string) $this->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'FS';
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function cashierShifts(): HasMany
    {
        return $this->hasMany(CashierShift::class);
    }

    public function receivedPayments(): HasMany
    {
        return $this->hasMany(OrderPayment::class, 'received_by');
    }

    public function receivedPurchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'received_by');
    }
}
