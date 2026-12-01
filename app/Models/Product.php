<?php

namespace App\Models;

use App\Support\Money;
use App\Support\PublicMediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Product extends Model
{
    use HasFactory;

    public const DEFAULT_REORDER_LEVEL = 5;

    public const STATUS_IN_STOCK = 'in_stock';

    public const STATUS_LOW_STOCK = 'low_stock';

    public const STATUS_OUT_OF_STOCK = 'out_of_stock';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'price',
        'discount_percent',
        'stock',
        'reorder_level',
        'category_id',
        'description',
        'image',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'stock' => 'integer',
            'reorder_level' => 'integer',
        ];
    }

    public function scopeLowStock(Builder $query): Builder
    {
        $product = $query->getModel();
        $stockColumn = $product->qualifyColumn('stock');

        if (Schema::hasColumn($product->getTable(), 'reorder_level')) {
            return $query->whereColumn($stockColumn, '<=', $product->qualifyColumn('reorder_level'));
        }

        return $query->where($stockColumn, '<=', self::DEFAULT_REORDER_LEVEL);
    }

    public function displaySku(): string
    {
        if (filled($this->sku)) {
            return (string) $this->sku;
        }

        return 'SKU-'.str_pad((string) ($this->id ?? 0), 4, '0', STR_PAD_LEFT);
    }

    public function imageUrl(): ?string
    {
        return PublicMediaUrl::resolve($this->image ?? null);
    }

    public function hasDiscount(): bool
    {
        return (float) ($this->discount_percent ?? 0) > 0;
    }

    public function originalPriceCents(): int
    {
        return Money::toCents($this->price ?? 0);
    }

    public function discountedPriceCents(): int
    {
        $originalCents = $this->originalPriceCents();

        if (! $this->hasDiscount()) {
            return $originalCents;
        }

        $percent = min(100.0, max(0.0, (float) $this->discount_percent));
        $discountCents = (int) round($originalCents * ($percent / 100));

        return max(0, $originalCents - $discountCents);
    }

    public function effectivePrice(): string
    {
        return Money::fromCents($this->discountedPriceCents());
    }

    public function discountSavings(): string
    {
        return Money::fromCents(max(0, $this->originalPriceCents() - $this->discountedPriceCents()));
    }

    public function formattedDiscountPercent(): string
    {
        $percent = (float) ($this->discount_percent ?? 0);

        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.');
    }

    public function reorderThreshold(?bool $hasReorderLevel = null): int
    {
        $useCustomLevel = $hasReorderLevel ?? array_key_exists('reorder_level', $this->attributes);

        return $useCustomLevel && $this->reorder_level !== null
            ? (int) $this->reorder_level
            : self::DEFAULT_REORDER_LEVEL;
    }

    public function stockStatus(?bool $hasReorderLevel = null): string
    {
        $currentStock = (int) $this->stock;

        if ($currentStock <= 0) {
            return self::STATUS_OUT_OF_STOCK;
        }

        if ($currentStock <= $this->reorderThreshold($hasReorderLevel)) {
            return self::STATUS_LOW_STOCK;
        }

        return self::STATUS_IN_STOCK;
    }

    public function stockStatusLabel(?bool $hasReorderLevel = null): string
    {
        return match ($this->stockStatus($hasReorderLevel)) {
            self::STATUS_OUT_OF_STOCK => __('dashboard.out_of_stock'),
            self::STATUS_LOW_STOCK => __('dashboard.low_stock'),
            default => __('dashboard.in_stock'),
        };
    }

    public function stockStatusBadgeClass(?bool $hasReorderLevel = null): string
    {
        return match ($this->stockStatus($hasReorderLevel)) {
            self::STATUS_OUT_OF_STOCK => 'bg-danger',
            self::STATUS_LOW_STOCK => 'bg-warning text-dark',
            default => 'bg-success',
        };
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
