<?php

namespace App\Services\Recovery;

use App\Services\Audit\AuditLogger;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Brings a restored copy of the production backup (the "source" connection) into this application's database.
 *
 * The two schemas are the same apart from the declared ENH-1 column, so every table is copied row by row with its ORIGINAL ids,
 * in batches, inside ONE transaction:
 *  - rows that already exist (same primary key) are left alone, so the import can be repeated safely;
 *  - rows that clash with an existing record on another unique key (e.g. a chart-of-accounts code) are not duplicated: the existing
 *    record is used and every reference to the source id in later tables is rewritten (reported as "remapped");
 *  - roles and permissions that already exist by slug/code are re-keyed to the production ids first (their foreign keys cascade),
 *    so the production role grants and user assignments line up;
 *  - ENH-1 (accounting_transactions.account_id) is filled with the default account of the user who created the transaction.
 * Foreign-key triggers are switched off while loading (needs a privileged database role) and every constraint is verified before the
 * transaction commits; any violation, unresolved clash or failure rolls everything back.
 */
class ProductionRecoveryService
{
    /** Tables never copied: the source's own migration bookkeeping. */
    private const SKIP = ['_prisma_migrations', 'migrations'];

    /** @var array<string, array<string, string>> table => (source id => destination id) for remapped rows */
    private array $remap = [];

    /** @var list<string> */
    private array $notes = [];

    private Connection $source;

    private Connection $dest;

    public function __construct(private readonly AuditLogger $audit, ?string $sourceConnection = null)
    {
        $this->source = DB::connection($sourceConnection ?? 'recovery_source');
        $this->dest = DB::connection();
    }

    /**
     * @return array{tables: array<string, array<string, mixed>>, totals: array<string, int>, notes: list<string>, dry_run: bool}
     */
    public function import(bool $dryRun = false, ?callable $progress = null, bool $allowProduction = false): array
    {
        $this->guardEnvironment($allowProduction);
        $this->requirePrivilegedRole();

        $tables = $this->tablesInOrder();
        $report = [];
        $started = microtime(true);

        $this->dest->beginTransaction();

        try {
            $this->dest->statement("SET LOCAL lock_timeout = '15s'");
            $this->rekeyRolesAndPermissions();
            $this->notes = [...$this->notes, ...array_map(fn ($t) => "trigger {$t} does not run during the import (insert-time trigger skipped)", $this->insertTriggers())];
            $this->dest->statement('SET LOCAL session_replication_role = replica');

            foreach ($tables as $table) {
                $report[$table] = $this->copyTable($table);

                if ($progress) {
                    $progress($table, $report[$table]);
                }
            }

            $violations = $this->foreignKeyViolations();
            $unresolved = array_sum(array_column($report, 'unresolved'));

            if ($violations !== [] || $unresolved > 0) {
                throw new RuntimeException('Import rolled back. Foreign-key violations: '.json_encode($violations).'; unresolved clashes: '.$unresolved);
            }

            // Reconcile INSIDE the transaction: nothing is committed unless every source row is present and every numeric total matches.
            $check = $this->verify();

            if (! $check['ok']) {
                throw new RuntimeException('Import rolled back. Reconciliation failed for: '.implode(', ', array_keys(array_filter($check['tables'], fn ($t) => $t['missing'] > 0 || $t['sum_mismatches'] !== []))));
            }

            if ($dryRun) {
                $this->dest->rollBack();
            } else {
                $this->audit->record('recovery.production_imported', 'database', '*', null, ['tables' => count($report), 'rows_inserted' => array_sum(array_column($report, 'inserted')), 'remapped' => array_sum(array_column($report, 'remapped'))]);
                $this->dest->commit();
            }
        } catch (\Throwable $e) {
            if ($this->dest->transactionLevel() > 0) {
                $this->dest->rollBack();
            }

            Log::error('Production recovery import failed and was rolled back', ['error' => $e->getMessage()]);

            throw $e;
        } finally {
            // SET LOCAL ends with the transaction; make sure the session can never keep a relaxed role.
            $this->dest->statement('SET session_replication_role = DEFAULT');
        }

        $totals = ['source_rows' => array_sum(array_column($report, 'source')), 'inserted' => array_sum(array_column($report, 'inserted')), 'already_present' => array_sum(array_column($report, 'present')), 'remapped' => array_sum(array_column($report, 'remapped'))];
        Log::info('Production recovery import finished', $totals + ['dry_run' => $dryRun, 'seconds' => round(microtime(true) - $started, 1)]);

        return ['tables' => $report, 'totals' => $totals, 'notes' => $this->notes, 'dry_run' => $dryRun];
    }

    /** A production database is only touched on purpose, with the application in maintenance mode. */
    private function guardEnvironment(bool $allowProduction): void
    {
        if (app()->environment('production')) {
            if (! $allowProduction) {
                throw new RuntimeException('Refusing to import into a production environment without --allow-production.');
            }

            if (! app()->isDownForMaintenance()) {
                throw new RuntimeException('Put the application in maintenance mode (php artisan down) before importing into production.');
            }
        }
    }

    /** The import switches foreign-key triggers off while loading, which only a superuser may do. Fail early with a clear message. */
    private function requirePrivilegedRole(): void
    {
        if (! (bool) $this->dest->selectOne('select rolsuper as s from pg_roles where rolname = current_user')->s) {
            throw new RuntimeException('The database role must be a superuser to set session_replication_role. Nothing was changed.');
        }
    }

    /** @return list<string> user triggers that fire on INSERT (they are skipped while foreign-key triggers are off) */
    private function insertTriggers(): array
    {
        return array_map(fn ($r) => $r->name, $this->dest->select('select tgrelid::regclass::text || \'.\' || tgname as name from pg_trigger where not tgisinternal and (tgtype & 4) <> 0'));
    }

    /**
     * Compares the source with the destination: every source row is present (directly or through a remap), and the sum of every
     * numeric column matches over exactly those rows.
     *
     * @return array{tables: array<string, array<string, mixed>>, ok: bool}
     */
    public function verify(): array
    {
        $result = [];
        $ok = true;

        foreach ($this->tablesInOrder() as $table) {
            $pk = $this->primaryKey($table);
            $count = (int) $this->source->table($table)->count();
            $entry = ['source' => $count, 'present' => 0, 'missing' => 0, 'sum_mismatches' => []];

            if ($count > 0 && count($pk) === 1) {
                $numeric = $this->numericColumns($table);
                $sourceSums = $this->sums($this->source, $table, $numeric);
                $destSums = array_fill_keys($numeric, '0');

                foreach (array_chunk($this->source->table($table)->pluck($pk[0])->all(), 2000) as $ids) {
                    $ids = $this->resolveIds($table, $pk[0], $ids);
                    $entry['present'] += $this->dest->table($table)->whereIn($pk[0], $ids)->count();

                    foreach ($this->sums($this->dest, $table, $numeric, $pk[0], $ids) as $column => $value) {
                        $destSums[$column] = bcadd($destSums[$column], $value, 4);
                    }
                }

                foreach ($numeric as $column) {
                    if (bccomp($sourceSums[$column], $destSums[$column], 4) !== 0) {
                        $entry['sum_mismatches'][$column] = ['source' => $sourceSums[$column], 'destination' => $destSums[$column]];
                    }
                }
            } elseif ($count > 0) {
                $entry['present'] = $this->presentComposite($table, $pk);
            }

            $entry['missing'] = $count - $entry['present'];
            $ok = $ok && $entry['missing'] === 0 && $entry['sum_mismatches'] === [];
            $result[$table] = $entry;
        }

        return ['tables' => $result, 'ok' => $ok];
    }

    /**
     * Re-derives the owner and ownership basis of the ledger transactions that came from the backup (also those imported earlier).
     * Only rows whose owner or basis would change are touched; each change is logged in a CSV and counted in the audit trail.
     *
     * @return array{transactions: int, by_basis: array<string, int>, changed: int, owner_changed: int, log: ?string, dry_run: bool}
     */
    public function refreshLedgerOwnership(bool $dryRun = false): array
    {
        $map = app(LedgerOwnershipResolver::class)->resolve($this->source);
        $existing = [];

        foreach ($this->dest->table('accounting_transactions')->whereIn('id', array_keys($map))->get(['id', 'account_id', 'ownership_basis']) as $row) {
            $existing[$row->id] = $row;
        }

        $changes = [];

        foreach ($map as $id => $new) {
            $old = $existing[$id] ?? null;

            if ($old !== null && ($old->account_id !== $new['account_id'] || $old->ownership_basis !== $new['basis'])) {
                $changes[$id] = [$old->account_id, $old->ownership_basis, $new['account_id'], $new['basis']];
            }
        }

        $log = null;
        $this->dest->beginTransaction();

        try {
            if (! $dryRun && $changes !== []) {
                foreach ($changes as $id => [, , $account, $basis]) {
                    $this->dest->table('accounting_transactions')->where('id', $id)->update(['account_id' => $account, 'ownership_basis' => $basis]);
                }

                $log = storage_path('app/private/recovery/ledger_ownership_'.now()->format('Ymd_His').'.csv');
                File::ensureDirectoryExists(dirname($log));
                File::put($log, "transaction_id,old_account_id,old_basis,new_account_id,new_basis\n".implode("\n", array_map(fn ($id, $c) => $id.','.implode(',', array_map(fn ($v) => $v ?? '', $c)), array_keys($changes), $changes))."\n");
                $this->audit->record('recovery.ledger_ownership_refreshed', 'accounting_transactions', '*', null, ['changed' => count($changes), 'owner_changed' => count(array_filter($changes, fn ($c) => $c[0] !== $c[2])), 'log' => basename($log)]);
            }

            $dryRun ? $this->dest->rollBack() : $this->dest->commit();
        } catch (\Throwable $e) {
            $this->dest->rollBack();

            throw $e;
        }

        return ['transactions' => count($map), 'by_basis' => array_count_values(array_map(fn ($m) => (string) $m['basis'], $map)), 'changed' => count($changes), 'owner_changed' => count(array_filter($changes, fn ($c) => $c[0] !== $c[2])), 'log' => $log, 'dry_run' => $dryRun];
    }

    // ------------------------------------------------------------------ roles and permissions

    /** Existing roles/permissions that match a production one by slug/code take over the production id (FKs cascade). */
    private function rekeyRolesAndPermissions(): void
    {
        foreach (['platform_roles' => 'slug', 'platform_permissions' => 'code'] as $table => $key) {
            $existing = $this->dest->table($table)->pluck('id', $key);

            foreach ($this->source->table($table)->get(['id', $key]) as $row) {
                $current = $existing[$row->{$key}] ?? null;

                if ($current !== null && $current !== $row->id && ! $this->dest->table($table)->where('id', $row->id)->exists()) {
                    $this->dest->table($table)->where('id', $current)->update(['id' => $row->id]);
                    $this->notes[] = "{$table}: '{$row->{$key}}' re-keyed to its production id";
                }
            }
        }
    }

    // ------------------------------------------------------------------ copying

    /** @return array<string, mixed> */
    private function copyTable(string $table): array
    {
        $columns = $this->commonColumns($table);
        $pk = $this->primaryKey($table);
        $fks = $this->foreignKeysOf($table);
        $uniques = $this->uniqueKeys($table);
        $report = ['source' => 0, 'inserted' => 0, 'present' => 0, 'remapped' => 0, 'unresolved' => 0];
        $owners = $table === 'accounting_transactions' && $this->hasColumn($this->dest, $table, 'account_id') && ! $this->hasColumn($this->source, $table, 'account_id') ? app(LedgerOwnershipResolver::class)->resolve($this->source) : null;
        $size = max(1, min(500, intdiv(60000, count($columns) + 3)));
        $buffer = [];

        foreach ($this->source->table($table)->select($columns)->cursor() as $row) {
            $row = (array) $row;
            $report['source']++;

            if ($owners !== null) {
                $row['account_id'] = $owners[$row['id']]['account_id'] ?? null;
                $row['ownership_basis'] = $owners[$row['id']]['basis'] ?? null;
            }

            foreach ($fks as $column => $parent) {
                if (($row[$column] ?? null) !== null && isset($this->remap[$parent][$row[$column]])) {
                    $row[$column] = $this->remap[$parent][$row[$column]];
                }
            }

            $buffer[] = $row;

            if (count($buffer) >= $size) {
                $this->flush($table, $pk, $uniques, $buffer, $report);
                $buffer = [];
            }
        }

        $this->flush($table, $pk, $uniques, $buffer, $report);

        return $report;
    }

    /**
     * @param  list<string>  $pk
     * @param  list<list<string>>  $uniques
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, int>  $report
     */
    private function flush(string $table, array $pk, array $uniques, array $rows, array &$report): void
    {
        if ($rows === []) {
            return;
        }

        $single = count($pk) === 1 ? $pk[0] : null;

        if ($single !== null) {
            $present = $this->dest->table($table)->whereIn($single, array_column($rows, $single))->pluck($single)->flip()->all();
            $report['present'] += count($present);
            $rows = array_values(array_filter($rows, fn ($r) => ! isset($present[$r[$single]])));

            // A different row that already owns one of the unique keys is the same real-world record: use it instead of duplicating.
            foreach ($rows as $i => $row) {
                $owner = $this->ownerOfUniqueKey($table, $single, $uniques, $row);

                if ($owner !== null) {
                    $this->remap[$table][$row[$single]] = $owner;
                    $report['remapped']++;
                    $this->notes[] = "{$table}: {$row[$single]} already exists as {$owner} (same unique key); references were redirected";
                    unset($rows[$i]);
                }
            }

            $rows = array_values($rows);
        }

        if ($rows === []) {
            return;
        }

        $inserted = $this->dest->table($table)->insertOrIgnore($rows);
        $report['inserted'] += $inserted;

        if ($single === null) {
            $report['present'] += count($rows) - $inserted;
        } else {
            $report['unresolved'] += count($rows) - $inserted;
        }
    }

    /** @param  list<list<string>>  $uniques */
    private function ownerOfUniqueKey(string $table, string $pk, array $uniques, array $row): ?string
    {
        foreach ($uniques as $columns) {
            $where = [];

            foreach ($columns as $column) {
                if (($row[$column] ?? null) === null) {
                    continue 2;
                }

                $where[$column] = $row[$column];
            }

            $found = $this->dest->table($table)->where($where)->value($pk);

            if ($found !== null) {
                return (string) $found;
            }
        }

        return null;
    }

    // ------------------------------------------------------------------ metadata

    /** @return list<string> source tables ordered so that referenced tables come first (cycles broken by name) */
    private function tablesInOrder(): array
    {
        $tables = array_values(array_filter($this->source->table('information_schema.tables')->where('table_schema', $this->schema($this->source))->where('table_type', 'BASE TABLE')->orderBy('table_name')->pluck('table_name')->all(), fn ($t) => ! in_array($t, self::SKIP, true)));
        $missing = array_diff($tables, $this->dest->table('information_schema.tables')->where('table_schema', 'public')->pluck('table_name')->all());

        if ($missing !== []) {
            throw new RuntimeException('Destination is missing tables: '.implode(', ', $missing));
        }

        $deps = array_fill_keys($tables, []);

        foreach ($this->foreignKeyEdges($this->source) as [$child, $parent]) {
            if ($child !== $parent && isset($deps[$child], $deps[$parent])) {
                $deps[$child][$parent] = true;
            }
        }

        $ordered = [];

        while ($deps !== []) {
            $ready = array_keys(array_filter($deps, fn ($d) => array_diff_key($d, array_flip($ordered)) === []));
            $ready = $ready === [] ? [array_key_first($deps)] : $ready;

            foreach ($ready as $table) {
                $ordered[] = $table;
                unset($deps[$table]);
            }
        }

        return $ordered;
    }

    /** @return list<array{0: string, 1: string}> */
    private function foreignKeyEdges(Connection $db): array
    {
        return array_map(fn ($r) => [$r->child, $r->parent], $db->select("select conrelid::regclass::text as child, confrelid::regclass::text as parent from pg_constraint where contype = 'f'"));
    }

    /** @return array<string, string> fk column => referenced table (single-column FKs only) */
    private function foreignKeysOf(string $table): array
    {
        $out = [];

        foreach ($this->dest->select("select a.attname as col, confrelid::regclass::text as parent, array_length(c.conkey, 1) as n from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1] where c.contype = 'f' and c.conrelid = ?::regclass", ["public.\"{$table}\""]) as $fk) {
            if ((int) $fk->n === 1) {
                $out[$fk->col] = $fk->parent;
            }
        }

        return $out;
    }

    /** @return list<string> */
    private function primaryKey(string $table): array
    {
        return array_map(fn ($r) => $r->attname, $this->dest->select('select a.attname from pg_index i join pg_attribute a on a.attrelid = i.indrelid and a.attnum = any(i.indkey) where i.indrelid = ?::regclass and i.indisprimary order by array_position(i.indkey::int[], a.attnum::int)', ["public.\"{$table}\""]));
    }

    /** @return list<list<string>> non-primary, non-partial unique indexes made only of plain columns */
    private function uniqueKeys(string $table): array
    {
        $keys = [];

        foreach ($this->dest->select('select array_agg(a.attname order by k.ord) as cols from pg_index i cross join lateral unnest(i.indkey) with ordinality as k(attnum, ord) join pg_attribute a on a.attrelid = i.indrelid and a.attnum = k.attnum where i.indrelid = ?::regclass and i.indisunique and not i.indisprimary and i.indpred is null and 0 <> all(i.indkey) group by i.indexrelid', ["public.\"{$table}\""]) as $row) {
            $keys[] = array_map('trim', explode(',', trim($row->cols, '{}')));
        }

        return $keys;
    }

    /** @return list<string> columns present in both databases */
    private function commonColumns(string $table): array
    {
        $dest = $this->dest->table('information_schema.columns')->where('table_schema', 'public')->where('table_name', $table)->pluck('column_name')->all();
        $source = $this->source->table('information_schema.columns')->where('table_schema', $this->schema($this->source))->where('table_name', $table)->pluck('column_name')->all();
        $onlySource = array_diff($source, $dest);

        if ($onlySource !== []) {
            throw new RuntimeException("{$table}: columns {".implode(', ', $onlySource).'} exist in the backup but not in the application. Nothing was imported.');
        }

        return array_values(array_intersect($source, $dest));
    }

    private function hasColumn(Connection $db, string $table, string $column): bool
    {
        return $db->table('information_schema.columns')->where('table_schema', $this->schema($db))->where('table_name', $table)->where('column_name', $column)->exists();
    }

    private function schema(Connection $db): string
    {
        return (string) ($db->getConfig('search_path') ?: 'public');
    }

    /** @return list<string> */
    private function numericColumns(string $table): array
    {
        return array_values($this->source->table('information_schema.columns')->where('table_schema', $this->schema($this->source))->where('table_name', $table)
            ->whereIn('data_type', ['numeric', 'integer', 'bigint', 'smallint', 'double precision', 'real'])->orderBy('ordinal_position')->pluck('column_name')->all());
    }

    /**
     * @param  list<string>  $columns
     * @param  list<mixed>  $ids
     * @return array<string, string>
     */
    private function sums(Connection $db, string $table, array $columns, ?string $pk = null, array $ids = []): array
    {
        if ($columns === []) {
            return [];
        }

        $select = implode(', ', array_map(fn ($c) => "coalesce(sum(\"{$c}\"), 0)::text as \"{$c}\"", $columns));
        $row = (array) $db->table($table)->when($pk !== null, fn ($q) => $q->whereIn($pk, $ids))->selectRaw($select)->first();

        return array_map(fn ($v) => (string) $v, $row);
    }

    /**
     * The destination ids standing for these source ids: the same id, or (for a record that clashed on another unique key
     * and was reused) the existing record that owns that key. Works from a fresh run too, because it only looks at the data.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    private function resolveIds(string $table, string $pk, array $ids): array
    {
        $present = $this->dest->table($table)->whereIn($pk, $ids)->pluck($pk)->flip()->all();
        $resolved = array_values(array_filter($ids, fn ($id) => isset($present[$id])));
        $missing = array_values(array_filter($ids, fn ($id) => ! isset($present[$id])));

        if ($missing !== []) {
            $uniques = $this->uniqueKeys($table);

            foreach ($this->source->table($table)->whereIn($pk, $missing)->get() as $row) {
                $owner = $this->ownerOfUniqueKey($table, $pk, $uniques, (array) $row);

                if ($owner !== null) {
                    $resolved[] = $owner;
                }
            }
        }

        return $resolved;
    }

    /** @param  list<string>  $pk */
    private function presentComposite(string $table, array $pk): int
    {
        $present = 0;

        foreach ($this->source->table($table)->get() as $row) {
            $present += $this->dest->table($table)->where(collect($pk)->mapWithKeys(fn ($c) => [$c => $row->{$c}])->all())->exists() ? 1 : 0;
        }

        return $present;
    }

    /** @return array<string, int> constraint => number of orphan rows */
    private function foreignKeyViolations(): array
    {
        $violations = [];

        foreach ($this->dest->select("select conname, conrelid::regclass::text as child, confrelid::regclass::text as parent, conkey, confkey, conrelid, confrelid as parent_oid from pg_constraint where contype = 'f'") as $fk) {
            $childCols = $this->attributeNames((int) $fk->conrelid, $fk->conkey);
            $parentCols = $this->attributeNames((int) $fk->parent_oid, $fk->confkey);
            $join = implode(' and ', array_map(fn ($c, $p) => "c.\"{$c}\" = p.\"{$p}\"", $childCols, $parentCols));
            $notNull = implode(' and ', array_map(fn ($c) => "c.\"{$c}\" is not null", $childCols));
            $count = (int) $this->dest->selectOne("select count(*) as n from {$fk->child} c where {$notNull} and not exists (select 1 from {$fk->parent} p where {$join})")->n;

            if ($count > 0) {
                $violations[$fk->conname] = $count;
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private function attributeNames(int $table, string $positions): array
    {
        $names = [];

        foreach (array_map('intval', explode(',', trim($positions, '{}'))) as $attnum) {
            $names[] = $this->dest->selectOne('select attname from pg_attribute where attrelid = ? and attnum = ?', [$table, $attnum])->attname;
        }

        return $names;
    }

    public function newRunId(): string
    {
        return Str::uuid()->toString();
    }
}
