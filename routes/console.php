<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-sync holidays daily at 3:00 AM (fetches current & next year)
Schedule::command('holidays:sync')
    ->dailyAt('03:00')
    ->description('Sync national holidays from GitHub (current & next year)');

// Force sync on Jan 1st for new year data
Schedule::command('holidays:sync --year=' . (date('Y') + 1) . ' --force')
    ->yearlyOn(1, 1, '03:15')
    ->description('Force sync holidays for next year on Jan 1st');
