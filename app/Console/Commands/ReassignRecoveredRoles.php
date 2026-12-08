<?php

namespace App\Console\Commands;

use App\Services\Recovery\RoleAssignmentPlanner;
use Illuminate\Console\Command;

class ReassignRecoveredRoles extends Command
{
    protected $signature = 'gemura:recovery:roles {--apply : Write the changes (default is a dry run)} {--rollback= : Restore the roles recorded in a plan file}';

    protected $description = 'Replace the blanket system_admin role of account owners with the least-privilege role each person needs (dry run by default)';

    public function handle(RoleAssignmentPlanner $planner): int
    {
        if ($this->option('rollback')) {
            $this->info('Restored '.$planner->rollback((string) $this->option('rollback')).' assignment(s).');

            return self::SUCCESS;
        }

        $plan = $planner->plan();
        $this->table(['measure', 'count'], collect($plan['summary'])->map(fn ($n, $k) => [$k, $n])->values()->all());

        if (! $this->option('apply')) {
            $this->warn('DRY RUN: nothing was written. Re-run with --apply.');

            return self::SUCCESS;
        }

        $result = $planner->apply($plan);
        $this->info("Changed {$result['changed']} assignment(s). Rollback file: {$result['file']}");

        return self::SUCCESS;
    }
}
