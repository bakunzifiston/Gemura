<?php

namespace App\Services\Recovery;

use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * The ONLY way a recovered historical value is corrected: from a file of corrections that a named person approved, one row per value.
 * Nothing is ever deduced here and nothing is deleted. Each row names the record, the column, the value it is expected to hold NOW
 * (so a stale file cannot overwrite a newer edit), the new value, who approved it, the approval reference and the reason.
 *
 * Only whitelisted columns can change. Every applied correction is written to a log file (old and new value) and the audit trail, and
 * the whole file can be rolled back from that log. Dry run is the default.
 */
class ApprovedCorrections
{
    /** table.column => rule for the new value */
    private const ALLOWED = [
        'milk_sales.sale_at' => 'datetime',
        'users.nid' => 'nullable_string',
    ];

    public const COLUMNS = ['table', 'id', 'column', 'expected_old', 'new_value', 'approved_by', 'approval_ref', 'reason'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{rows: list<array<string, mixed>>, problems: list<string>, ok: bool}
     */
    public function plan(string $file): array
    {
        $lines = array_map('str_getcsv', array_filter(explode("\n", (string) File::get($file)), fn ($l) => trim($l) !== ''));
        $header = array_shift($lines) ?? [];

        if ($header !== self::COLUMNS) {
            throw new InvalidArgumentException('The header must be exactly: '.implode(',', self::COLUMNS));
        }

        $rows = [];
        $problems = [];

        foreach ($lines as $i => $cells) {
            $n = $i + 2;
            $row = array_combine(self::COLUMNS, array_pad($cells, count(self::COLUMNS), ''));
            $key = $row['table'].'.'.$row['column'];

            foreach (['approved_by', 'approval_ref', 'reason'] as $required) {
                if (trim((string) $row[$required]) === '') {
                    $problems[] = "line {$n}: {$required} is required";
                }
            }

            if (! isset(self::ALLOWED[$key])) {
                $problems[] = "line {$n}: {$key} may not be corrected with this tool";

                continue;
            }

            $current = DB::table($row['table'])->where('id', $row['id'])->value($row['column']);

            if ($current === null && ! DB::table($row['table'])->where('id', $row['id'])->exists()) {
                $problems[] = "line {$n}: record not found";

                continue;
            }

            if ((string) $current !== (string) $row['expected_old']) {
                $problems[] = "line {$n}: the current value is not the expected one (the record changed since the file was prepared)";

                continue;
            }

            if (self::ALLOWED[$key] === 'datetime') {
                try {
                    $date = Carbon::parse($row['new_value']);
                } catch (\Throwable) {
                    $problems[] = "line {$n}: new_value is not a date";

                    continue;
                }

                if ($date->gt(now()->addHour()) || $date->year < 2000) {
                    $problems[] = "line {$n}: the date must be between 2000 and now";

                    continue;
                }

                $row['new_value'] = $date->format('Y-m-d H:i:s');
            }

            $rows[] = $row;
        }

        return ['rows' => $rows, 'problems' => $problems, 'ok' => $problems === []];
    }

    /**
     * Applies a plan with no problems (all or nothing). Returns the log file path.
     *
     * @param  array{rows: list<array<string, mixed>>, problems: list<string>, ok: bool}  $plan
     */
    public function apply(array $plan): string
    {
        if (! $plan['ok']) {
            throw new InvalidArgumentException('The file has problems; nothing was applied.');
        }

        $log = storage_path('app/private/recovery/corrections_'.now()->format('Ymd_His').'.json');
        File::ensureDirectoryExists(dirname($log));

        DB::transaction(function () use ($plan, $log) {
            File::put($log, json_encode($plan['rows'], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            foreach ($plan['rows'] as $r) {
                DB::table($r['table'])->where('id', $r['id'])->where($r['column'], $r['expected_old'] === '' ? null : $r['expected_old'])->update([$r['column'] => $r['new_value'] === '' ? null : $r['new_value']]);
                $this->audit->record('recovery.correction_applied', $r['table'], (string) $r['id'], null, ['column' => $r['column'], 'old' => $r['expected_old'], 'new' => $r['new_value'], 'approved_by' => $r['approved_by'], 'approval_ref' => $r['approval_ref'], 'reason' => $r['reason'], 'log' => basename($log)]);
            }
        });

        return $log;
    }

    /** Restores every old value recorded in a log written by apply(). Returns the number of values restored. */
    public function rollback(string $log): int
    {
        $rows = json_decode((string) File::get($log), true, 512, JSON_THROW_ON_ERROR);
        $restored = 0;

        DB::transaction(function () use ($rows, &$restored) {
            foreach ($rows as $r) {
                $restored += DB::table($r['table'])->where('id', $r['id'])->update([$r['column'] => $r['expected_old'] === '' ? null : $r['expected_old']]);
                $this->audit->record('recovery.correction_rolled_back', $r['table'], (string) $r['id'], null, ['column' => $r['column'], 'restored' => $r['expected_old'], 'approval_ref' => $r['approval_ref']]);
            }
        });

        return $restored;
    }
}
