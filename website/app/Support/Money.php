<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    public static function toCents(string|int|float $amount): int
    {
        $value = (string) $amount;
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $value)) {
            throw new InvalidArgumentException('Money amounts must be non-negative with at most two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public static function toSignedCents(string|int|float $amount): int
    {
        $value = (string) $amount;
        $isNegative = str_starts_with($value, '-');
        $cents = self::toCents($isNegative ? substr($value, 1) : $value);

        return $isNegative ? -$cents : $cents;
    }

    public static function fromCents(int $amount): string
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Money amounts cannot be negative.');
        }

        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function fromSignedCents(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign.self::fromCents(abs($amount));
    }
}
