<?php

namespace App\Services\Dairy;

/**
 * Metering is never exact: declared volumes may exceed the gate volume by the configured margin.
 */
class Tolerance
{
    /** Largest volume (litres, 3 decimals) that may be declared/credited against a gate volume. */
    public static function ceiling(string $gateVolume): string
    {
        $factor = bcadd('1', bcdiv((string) config('dairy.volume_tolerance_pct'), '100', 6), 6);

        return bcmul($gateVolume, $factor, 3);
    }
}
