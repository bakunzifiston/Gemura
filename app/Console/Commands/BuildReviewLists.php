<?php

namespace App\Console\Commands;

use App\Services\Recovery\ReviewLists;
use Illuminate\Console\Command;

class BuildReviewLists extends Command
{
    protected $signature = 'gemura:recovery:review-lists {--dry-run : Count only, write no files}';

    protected $description = 'Build the per-account confirmation lists (D3 D4 D5 D8 D9). Read-only: nothing is reversed, posted, merged, deleted or edited';

    public function handle(ReviewLists $lists): int
    {
        $summary = $lists->build();
        $this->table(['list', 'accounts', 'rows'], collect($summary)->map(fn ($s, $l) => [$l, $s['accounts'], $s['rows']])->values()->all());

        if (! $this->option('dry-run')) {
            $this->info('Written to '.$lists->write().' (see INDEX.csv). Files contain personal data: keep them private.');
        }

        return self::SUCCESS;
    }
}
