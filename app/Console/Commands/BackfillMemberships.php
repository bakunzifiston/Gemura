<?php

namespace App\Console\Commands;

use App\Authorization\MembershipBackfillService;
use Illuminate\Console\Command;

class BackfillMemberships extends Command
{
    protected $signature = 'gemura:memberships:backfill
                            {--apply : Write the memberships. Without this flag the command is a dry run}
                            {--report= : Write the full plan (ids only) as JSON to this path}';

    protected $description = 'Create missing account_memberships for valid active user_accounts assignments (dry run by default; idempotent).';

    public function handle(MembershipBackfillService $backfill): int
    {
        $plan = $backfill->plan();

        $this->table(['Metric', 'Count'], collect($plan['summary'])->map(fn ($v, $k) => [$k, $v])->values()->all());

        if ($path = $this->option('report')) {
            file_put_contents($path, json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
            $this->line("Report written to {$path}");
        }

        if (! $this->option('apply')) {
            $this->warn('DRY RUN: nothing was written. Re-run with --apply to create the memberships.');

            return self::SUCCESS;
        }

        $inserted = $backfill->apply($plan);
        $this->info("Created {$inserted} membership(s). Existing memberships and all user_accounts rows were left untouched.");

        return self::SUCCESS;
    }
}
