<?php

namespace App\Support;

/** Maps a status value to a badge tone, so the same word always has the same colour everywhere. */
class StatusTone
{
    public static function for(string $value): string
    {
        return match (true) {
            in_array($value, ['active', 'accepted', 'paid', 'delivered', 'approved', 'completed', 'verified', 'credited', 'generated', 'read', 'live', 'posted', 'success', 'closed'], true) => 'success',
            in_array($value, ['pending', 'partial', 'partially_accepted', 'processing', 'submitted', 'shipped', 'needs_changes', 'warning', 'unread', 'draft', 'out_of_stock'], true) => 'warning',
            in_array($value, ['rejected', 'cancelled', 'dead', 'deleted', 'unpaid', 'error', 'failed', 'returned', 'reversed'], true) => 'danger',
            in_array($value, ['date_implausible', 'same_party', 'paid_not_accepted', 'duplicate_probable', 'duplicate_possible', 'no_relationship'], true) => 'warning',
            $value === 'placeholder_party' => 'info',
            in_array($value, ['supplier', 'sold'], true) => 'brand',
            in_array($value, ['info', 'customer', 'bought'], true) => 'info',
            default => 'neutral',
        };
    }

    public static function isStatusField(string $key): bool
    {
        return $key === 'status' || str_ends_with($key, '_status') || in_array($key, ['party_role', 'sale_direction', 'payment_state', 'credit_state', 'review'], true);
    }

    /** Whether a table cell of this field is shown as a badge. */
    public static function isBadge(string $type, string $key): bool
    {
        return self::isStatusField($key) && (in_array($type, ['enum', 'choice'], true) || in_array($key, ['party_role', 'sale_direction'], true)) || ($type === 'computed' && in_array($key, ['payment_state', 'credit_state', 'review'], true));
    }
}
