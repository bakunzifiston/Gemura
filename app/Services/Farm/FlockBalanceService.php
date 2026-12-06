<?php

namespace App\Services\Farm;

use App\Enums\FlockMovementType;
use App\Models\FlockDailyRecord;
use App\Models\FlockMovement;
use App\Models\PoultryFlock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The head-count ledger of a flock.
 *
 *   balance(day) = opening + sum(intake, transfer_in, +adjustment) - sum(sale, transfer_out, -adjustment)
 *                  - sum(daily mortality), for all events up to and including that day.
 *
 * The balance must never be negative on any day. poultry_flocks.current_head_count is always
 * re-derived from the ledger inside the same transaction as the change.
 */
class FlockBalanceService
{
    /** Locks the flock row so concurrent writers are serialised. */
    public function lock(string $flockId): void
    {
        DB::table('poultry_flocks')->where('id', $flockId)->lockForUpdate()->first();
    }

    public static function delta(FlockMovementType $type, int $quantity): int
    {
        return match ($type) {
            FlockMovementType::Intake, FlockMovementType::TransferIn, FlockMovementType::Adjustment => $quantity,
            FlockMovementType::Sale, FlockMovementType::TransferOut => -$quantity,
        };
    }

    /**
     * Re-derives the balance, rejects a negative day, and stores current_head_count.
     *
     * @throws ValidationException
     */
    public function sync(string $flockId, string $errorField = 'quantity'): int
    {
        $flock = PoultryFlock::query()->findOrFail($flockId);
        $days = [];

        foreach (FlockMovement::query()->where('flock_id', $flockId)->get(['movement_date', 'type', 'quantity']) as $movement) {
            $key = $movement->movement_date->format('Y-m-d');
            $days[$key] = ($days[$key] ?? 0) + self::delta($movement->type, (int) $movement->quantity);
        }

        foreach (FlockDailyRecord::query()->where('flock_id', $flockId)->get(['record_date', 'mortality_count']) as $record) {
            $key = $record->record_date->format('Y-m-d');
            $days[$key] = ($days[$key] ?? 0) - (int) $record->mortality_count;
        }

        ksort($days);
        $balance = (int) $flock->opening_head_count;

        foreach ($days as $date => $net) {
            $balance += $net;

            if ($balance < 0) {
                throw ValidationException::withMessages([$errorField => __('resources.errors.flock_negative', ['date' => $date, 'balance' => $balance])]);
            }
        }

        DB::table('poultry_flocks')->where('id', $flockId)->update(['current_head_count' => $balance, 'updated_at' => now()]);

        return $balance;
    }
}
