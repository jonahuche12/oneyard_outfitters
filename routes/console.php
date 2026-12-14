<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Settles unknown or stuck reward deliveries with the airtime vendor.
Schedule::command('rewards:requery')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
