<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Grace 90s: client yang masih hidup sempat submit sebelum server mark expired.
Schedule::command('grades:expire')->everyMinute()->withoutOverlapping();
