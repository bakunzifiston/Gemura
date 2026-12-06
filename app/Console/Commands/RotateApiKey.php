<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use App\Services\Api\ApiKeyService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RotateApiKey extends Command
{
    protected $signature = 'gemura:api-keys:rotate {id : The api_keys.id (UUID) to replace}';

    protected $description = 'Issue a replacement for an API key and deactivate the old one. The new key is shown once.';

    public function handle(ApiKeyService $keys): int
    {
        $id = (string) $this->argument('id');
        $old = Str::isUuid($id) ? ApiKey::query()->find($id) : null;

        if ($old === null) {
            $this->error('No API key with that id.');

            return self::FAILURE;
        }

        [$new, $plain] = $keys->rotate($old);

        $this->info("Key {$old->id} deactivated; replacement {$new->id} created.");
        $this->warn('Copy the new key now. It is not stored and cannot be shown again:');
        $this->line($plain);

        return self::SUCCESS;
    }
}
