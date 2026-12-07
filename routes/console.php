<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('studyplane:dispatch-study-reminders')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('studyplane:prune-stale-data')
    ->dailyAt('02:30')
    ->withoutOverlapping();