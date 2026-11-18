<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Unpaid bookings are cancelled when their payment time is over (Booking::PAYMENT_TIMEOUT_MINUTES).
// The scheduler must be running: "php artisan schedule:work" locally, or a cron line "* * * * * php artisan schedule:run" on a server.
// (The lists also cancel late bookings when they are opened, so nobody sees a stale "pending".)
Schedule::command('bookings:expire')->everyMinute();
