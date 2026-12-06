<?php

namespace App\Support;

/** Maps a status value to a badge tone, so the same word always has the same colour everywhere. */
class StatusTone
{
    public static function for(string $value): string
    {
        return match (true) {
            in_array($value, ['active', 'accepted', 'paid', 'delivered', 'approved', 'completed', 'verified', 'generated', 'read', 'live', 'posted', 'success', 'closed'], true) => 'success',
            in_array($value, ['pending', 'partial', 'partially_accepted', 'processing', 'submitted', 'shipped', 'needs_changes', 'warning', 'unread', 'draft', 'out_of_stock'], true) => 'warning',
            in_array($value, ['rejected', 'cancelled', 'dead', 'deleted', 'unpaid', 'error', 'failed', 'returned', 'reversed'], true) => 'danger',
            in_array($value, ['info'], true) => 'info',
            default => 'neutral',
        };
    }

    public static function isStatusField(string $key): bool
    {
        return $key === 'status' || str_ends_with($key, '_status');
    }
}
