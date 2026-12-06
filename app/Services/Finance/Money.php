<?php

namespace App\Services\Finance;

/**
 * Two-decimal money arithmetic on strings (bcmath). Never floats.
 */
class Money
{
    /** Rounds a non-negative value half-up to two decimals. */
    public static function round(string $value): string
    {
        return bcadd(bcadd($value, '0.005', 3), '0', 2);
    }

    /** value * percent / 100, rounded half-up. */
    public static function percent(string $value, string $percent): string
    {
        return self::round(bcdiv(bcmul($value, $percent, 6), '100', 6));
    }

    public static function min(string $a, string $b): string
    {
        return bccomp($a, $b, 2) <= 0 ? $a : $b;
    }
}
