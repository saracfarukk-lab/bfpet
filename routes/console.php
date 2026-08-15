<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('kosar:release-expired-reservations')->everyFiveMinutes();
Schedule::command('kosar:dispatch-common-panel')->everyMinute();
Schedule::command('kosar:resolve-marketplace-jobs')->everyMinute();
Schedule::command('kosar:fetch-marketplace-orders')->everyFiveMinutes();
Schedule::command('kosar:sync-marketplace-price-stock')->everyFifteenMinutes();
