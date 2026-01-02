<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();


// Schedule::command('companies:delete-old-deactivated')->daily();
Schedule::command('bookings:cleanup-pending')->everyMinute();
Schedule::command('app:send-booking-reminders')->everyMinute();
// Schedule::command('send-booking-reminders')->hourly();




