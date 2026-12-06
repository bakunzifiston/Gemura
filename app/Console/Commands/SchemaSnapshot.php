<?php

namespace App\Console\Commands;

use App\Support\Database\SchemaEnhancements;
use App\Support\Database\SchemaIntrospector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SchemaSnapshot extends Command
{
    protected $signature = 'gemura:schema-snapshot
                            {--database= : Database to introspect (defaults to the configured one)}
                            {--output= : Write the JSON snapshot to this file instead of stdout}
                            {--without-enhancements : Remove the declared additive enhancements (compare with the original schema)}';

    protected $description = 'Dump a normalised description of a PostgreSQL schema (used for schema-compatibility checks)';

    public function handle(): int
    {
        $connection = 'pgsql';

        if ($database = $this->option('database')) {
            config(['database.connections.gemura_snapshot' => array_merge(
                config('database.connections.pgsql'),
                ['database' => $database],
            )]);
            $connection = 'gemura_snapshot';
        }

        $snapshot = (new SchemaIntrospector(DB::connection($connection)))->snapshot();
        if ($this->option('without-enhancements')) {
            $snapshot = SchemaEnhancements::strip($snapshot);
        }

        $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

        if ($path = $this->option('output')) {
            file_put_contents($path, $json);
            $this->info(sprintf('Snapshot written to %s (%d tables, %d enums).', $path, count($snapshot['tables']), count($snapshot['enums'])));
        } else {
            $this->line($json);
        }

        return self::SUCCESS;
    }
}
