<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily NASA sync. The download is about 2.3 MB and the import is idempotent.
// Runs only where a scheduler is started (see docs/docker.md).
Schedule::command('exoatlas:import')
    ->dailyAt('04:30')
    ->timezone('UTC')
    ->withoutOverlapping(60)
    ->runInBackground();
