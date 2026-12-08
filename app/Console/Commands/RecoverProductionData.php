<?php

namespace App\Console\Commands;

use App\Services\Recovery\ProductionRecoveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RecoverProductionData extends Command
{
    protected $signature = 'gemura:recovery:import {--dry-run : Run the whole import and roll it back} {--verify : Only compare the source with this database} {--allow-production : Required, together with maintenance mode, to import into a production environment} {--ownership : Re-derive the owner and ownership basis of the recovered ledger transactions} {--report= : Write the JSON result to this file}';

    protected $description = 'Import the restored production backup (connection "recovery_source") with its original ids; safe to repeat';

    public function handle(ProductionRecoveryService $recovery): int
    {
        if ($this->option('ownership')) {
            $result = $recovery->refreshLedgerOwnership((bool) $this->option('dry-run'));
            $this->table(['basis', 'transactions'], collect($result['by_basis'])->map(fn ($n, $b) => [$b, $n])->values()->all());
            $this->info(($result['dry_run'] ? 'DRY RUN. ' : '').$result['changed'].' transaction(s) changed ('.$result['owner_changed'].' with a different owner).'.($result['log'] ? ' Log: '.$result['log'] : ''));

            return self::SUCCESS;
        }

        $result = $this->option('verify') ? $recovery->verify() : $recovery->import((bool) $this->option('dry-run'), fn ($t, $r) => $this->line(sprintf('%-36s source %6d  inserted %6d  present %6d  remapped %4d', $t, $r['source'], $r['inserted'], $r['present'], $r['remapped'])), allowProduction: (bool) $this->option('allow-production'));

        if ($this->option('report')) {
            File::put($this->option('report'), json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        }

        if ($this->option('verify')) {
            foreach ($result['tables'] as $table => $r) {
                if ($r['missing'] > 0 || $r['sum_mismatches'] !== []) {
                    $this->error($table.': '.json_encode($r));
                }
            }

            $this->{$result['ok'] ? 'info' : 'error'}($result['ok'] ? 'Every source row is present and every numeric total matches.' : 'Reconciliation FAILED.');

            return $result['ok'] ? self::SUCCESS : self::FAILURE;
        }

        $this->info(($result['dry_run'] ? 'DRY RUN (rolled back). ' : 'Committed. ').json_encode($result['totals']));

        return self::SUCCESS;
    }
}
