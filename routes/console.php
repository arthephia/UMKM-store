<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\User;

Schedule::call(function () {
    User::whereNull('email_verified_at')
        ->where('created_at', '<=', now()->subMinutes(10))
        ->delete();
});

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('orders:expire-pending')->everyMinute()->withoutOverlapping();
