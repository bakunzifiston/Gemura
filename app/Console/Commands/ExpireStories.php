<?php

namespace App\Console\Commands;

use App\Services\Community\FeedService;
use Illuminate\Console\Command;

class ExpireStories extends Command
{
    protected $signature = 'gemura:stories:expire';

    protected $description = 'Marks stories past their expiry time as expired';

    public function handle(FeedService $feed): int
    {
        $this->info('Expired stories: '.$feed->expireStories());

        return self::SUCCESS;
    }
}
