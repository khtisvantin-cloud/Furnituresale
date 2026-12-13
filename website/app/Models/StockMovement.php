<?php

namespace App\Models;

use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    public const TYPE_OPENING_BALANCE = 'opening_balance';

    public const TYPE_INITIAL_STOCK = 'initial_stock';

    public const TYPE_SALE = 'sale';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_RETURN = 'return';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_PRODUCT_DELETED = 'product_deleted';

    public const TYPE_LABELS = [
        self::TYPE_OPENING_BALANCE => 'Opening balance',
        self::TYPE_INITIAL_STOCK => 'Initial stock',
        self::TYPE_SALE => 'Sale',
        self::TYPE_PURCHASE => 'Purchase received',
        self::TYPE_RETURN => 'Return restocked',
        self::TYPE_ADJUSTMENT => 'Manual adjustment',
        self::TYPE_PRODUCT_DELETED => 'Product removed',
    ];

    protected $fillable = [
        'product_id',
        'product_name',
        'user_id',
        'user_name',
        'movement_type',
        'quantity_delta',
        'stock_before',
        'stock_after',
        'reason',
        'reference_type',
        'reference_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity_delta' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    /**
     * Movement type labels in the active application locale.
     *
     * @return array<string, string>
     */
    public static function translatedTypeLabels(): array
    {
        $labels = [];
        foreach (self::TYPE_LABELS as $type => $fallback) {
            $key = 'dashboard.movement_type_'.$type;
            $translated = __($key);
            $labels[$type] = $translated === $key ? $fallback : $translated;
        }

        return $labels;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
