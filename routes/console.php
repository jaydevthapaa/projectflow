<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run the approaching-deadline check frequently enough to honor the 24-hour window.
Schedule::command('tasks:notify-deadlines-approaching')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// An overdue reminder is sent once per task, recipient and deadline date.
Schedule::command('tasks:notify-overdue')
    ->hourly()
    ->withoutOverlapping();
