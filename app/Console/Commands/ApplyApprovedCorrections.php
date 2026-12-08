<?php

namespace App\Console\Commands;

use App\Services\Recovery\ApprovedCorrections;
use Illuminate\Console\Command;

class ApplyApprovedCorrections extends Command
{
    protected $signature = 'gemura:recovery:corrections {file? : CSV of approved corrections} {--apply : Write the changes (default is a dry run)} {--rollback= : Restore the values recorded in a corrections log}';

    protected $description = 'Apply human-approved corrections to recovered records, with a log, audit entries and rollback (dry run by default)';

    public function handle(ApprovedCorrections $corrections): int
    {
        if ($this->option('rollback')) {
            $this->info('Restored '.$corrections->rollback((string) $this->option('rollback')).' value(s).');

            return self::SUCCESS;
        }

        $plan = $corrections->plan((string) $this->argument('file'));

        foreach ($plan['problems'] as $problem) {
            $this->error($problem);
        }

        $this->info(count($plan['rows']).' correction(s) valid, '.count($plan['problems']).' problem(s).');

        if (! $plan['ok']) {
            return self::FAILURE;
        }

        if (! $this->option('apply')) {
            $this->warn('DRY RUN: nothing was written. Re-run with --apply.');

            return self::SUCCESS;
        }

        $this->info('Applied. Log: '.$corrections->apply($plan));

        return self::SUCCESS;
    }
}
