<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('gemura:health:reminders')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('gemura:imports:purge')->hourly()->withoutOverlapping();
Schedule::command('gemura:stories:expire')->hourly()->withoutOverlapping();
Schedule::command('gemura:inventory:low-stock')->dailyAt('07:00')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
