<?php

namespace App\Console\Commands;

use App\Services\Dairy\RelationshipImportService;
use Illuminate\Console\Command;

class PurgeImportFiles extends Command
{
    protected $signature = 'gemura:imports:purge {--hours=2 : Remove files older than this many hours}';

    protected $description = 'Deletes bulk-import preview and report files (they contain personal data)';

    public function handle(RelationshipImportService $import): int
    {
        $this->info('Removed files: '.$import->purge((int) $this->option('hours')));

        return self::SUCCESS;
    }
}
