<?php

namespace App\Console\Commands;

use App\Services\Farm\HealthReminderService;
use Illuminate\Console\Command;

class SendHealthReminders extends Command
{
    protected $signature = 'gemura:health:reminders {--days=7 : Announce treatments due within this many days (and overdue ones)}';

    protected $description = 'Create notifications for upcoming and overdue animal treatments (idempotent).';

    public function handle(HealthReminderService $reminders): int
    {
        $created = $reminders->notify((int) $this->option('days'));
        $this->info("Created {$created} notification(s).");

        return self::SUCCESS;
    }
}
