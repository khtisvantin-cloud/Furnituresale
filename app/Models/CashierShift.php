<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashierShift extends Model
{
    protected $fillable = [
        'user_id',
        'payment_id_from',
        'opening_cash',
        'cash_received',
        'expected_cash',
        'counted_cash',
        'difference',
        'discrepancy_note',
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'difference' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'cashier_shift_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class, 'cashier_shift_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class, 'cashier_shift_id');
    }
}
