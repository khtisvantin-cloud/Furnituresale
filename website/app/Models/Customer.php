<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    public const TYPE_WALK_IN = 'walk_in';

    public const TYPE_REGULAR = 'regular';

    public const TYPE_VIP = 'vip';

    public const TYPE_WHOLESALE = 'wholesale';

    public const TYPE_CORPORATE = 'corporate';

    /**
     * Allowed customer types for the customer form and filters.
     *
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_REGULAR,
        self::TYPE_VIP,
        self::TYPE_CORPORATE,
    ];

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'customer_type',
        'map_or_telegram_link',
        'notes',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function customerTypeLabel(): ?string
    {
        if (! filled($this->customer_type)) {
            return null;
        }

        return match ($this->customer_type) {
            self::TYPE_WALK_IN => __('dashboard.customer_type_walk_in'),
            self::TYPE_REGULAR => __('dashboard.customer_type_regular'),
            self::TYPE_VIP => __('dashboard.customer_type_vip'),
            self::TYPE_WHOLESALE => __('dashboard.customer_type_wholesale'),
            self::TYPE_CORPORATE => __('dashboard.customer_type_corporate'),
            default => ucfirst(str_replace('_', ' ', (string) $this->customer_type)),
        };
    }

    public function customerTypeBadgeClass(): string
    {
        return match ($this->customer_type) {
            self::TYPE_VIP => 'badge-customer-vip',
            self::TYPE_WHOLESALE => 'badge-customer-wholesale',
            self::TYPE_CORPORATE => 'badge-customer-corporate',
            self::TYPE_REGULAR => 'badge-customer-regular',
            default => 'badge-customer-walkin',
        };
    }

    public function safeExternalLink(): ?string
    {
        $raw = trim((string) ($this->map_or_telegram_link ?? ''));

        if ($raw === '') {
            return null;
        }

        if (preg_match('/^@([A-Za-z0-9_]{3,64})$/', $raw, $matches)) {
            return 'https://t.me/'.$matches[1];
        }

        if (filter_var($raw, FILTER_VALIDATE_URL) !== false) {
            $scheme = strtolower((string) parse_url($raw, PHP_URL_SCHEME));

            if (in_array($scheme, ['http', 'https'], true)) {
                return $raw;
            }
        }

        return null;
    }

    public function isTelegramLink(): bool
    {
        $url = $this->safeExternalLink();

        if ($url === null) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array($host, ['t.me', 'telegram.me', 'www.t.me'], true);
    }
}
