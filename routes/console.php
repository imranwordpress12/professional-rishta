<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:process-expiries')
    ->timezone('Asia/Karachi')
    ->dailyAt('00:01')
    ->withoutOverlapping();

Schedule::command('backup:database')
    ->timezone('Asia/Karachi')
    ->dailyAt('02:30')
    ->withoutOverlapping();
