<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Follow-up reminders need the scheduler. On this XAMPP machine, run every minute:
// schtasks /Create /SC MINUTE /MO 1 /TN "SalesPangea Scheduler" /TR "D:\Xampp\php\php.exe D:\Xampp\htdocs\SalesPangea\artisan schedule:run"
Schedule::command('crm:send-follow-up-reminders')->dailyAt('08:00');

foreach (['09:00', '13:00', '17:00', '21:00'] as $slot) {
    Schedule::command('crm:sync-meta-leads')->dailyAt($slot)->timezone('Asia/Kolkata');
}
