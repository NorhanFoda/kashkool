<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('charges:generate')->dailyAt('01:00')->timezone('Africa/Cairo');
Schedule::command('charges:remind')->dailyAt('08:00')->timezone('Africa/Cairo');
Schedule::command('subscriptions:notify-ended-trials')->dailyAt('01:30')->timezone('Africa/Cairo');
Schedule::command('organizations:notify-upcoming-deletions')->dailyAt('09:00')->timezone('Africa/Cairo');
Schedule::command('organizations:purge-abandoned-trials')->dailyAt('02:00')->timezone('Africa/Cairo');
