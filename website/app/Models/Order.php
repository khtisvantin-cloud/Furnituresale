<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'cashier_shift_id',
        'customer_id',
        'customer_name',
        'total_amount',
        'amount_paid',
        'shipping_address',
        'payment_method',
        'status',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cashierShift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    public function returnedAmountCents(): int
    {
        if ($this->relationLoaded('returns')) {
            return $this->returns->sum(
                fn (OrderReturn $orderReturn): int => Money::toCents($orderReturn->returned_amount)
            );
        }

        if (array_key_exists('returns_sum_returned_amount', $this->attributes)) {
            $returnedAmount = $this->attributes['returns_sum_returned_amount'] ?? '0.00';
        } else {
            $returnedAmount = $this->returns()->sum('returned_amount');
        }

        return Money::toCents((string) $returnedAmount);
    }

    public function netTotalCents(): int
    {
        return Money::toCents($this->total_amount) - $this->returnedAmountCents();
    }

    public function netTotal(): string
    {
        return Money::fromCents($this->netTotalCents());
    }

    public function returnedAmount(): string
    {
        return Money::fromCents($this->returnedAmountCents());
    }

    public function balanceDueCents(): int
    {
        return max(0, $this->netTotalCents() - Money::toCents($this->amount_paid ?? 0));
    }

    public function balanceDue(): string
    {
        return Money::fromCents($this->balanceDueCents());
    }
}
