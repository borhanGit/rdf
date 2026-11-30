<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sms:send-due-reminders')
    ->dailyAt('10:30')
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping();
