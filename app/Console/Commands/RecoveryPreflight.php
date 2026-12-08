<?php

namespace App\Console\Commands;

use App\Services\Recovery\RecoveryReadiness;
use Illuminate\Console\Command;

class RecoveryPreflight extends Command
{
    protected $signature = 'gemura:recovery:preflight {--evidence : Also write the evidence lists (ids only) to storage/app/private/recovery}';

    protected $description = 'Read-only production-readiness checks (fails on a blocker) and access evidence lists';

    public function handle(RecoveryReadiness $readiness): int
    {
        $checks = $readiness->checks();
        $this->table(['check', 'status', 'detail'], array_map(fn ($c) => [$c['check'], strtoupper($c['status']), $c['detail']], $checks));

        if ($this->option('evidence')) {
            foreach ($readiness->writeEvidence() as $name => $path) {
                $this->line("{$name}: {$path}");
            }
        }

        $failed = count(array_filter($checks, fn ($c) => $c['status'] === 'fail'));
        $failed > 0 ? $this->error("{$failed} blocker(s).") : $this->info('No blockers.');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
