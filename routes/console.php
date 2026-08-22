<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('schedules:generate-next-day')
    ->dailyAt('00:00');

Schedule::command('attendance:mark-absent')->dailyAt('23:55');

  //ResetAnnualLeaveBalance
Schedule::command('leave:reset-annual-balance')->yearlyOn(1, 1, '00:10');

//	Purge terjadwal (foto lama, embedding nonaktif)
Schedule::command('attendance:purge-photos')->weeklyOn(1, '01:00');
Schedule::command('face:purge-inactive-embeddings')->dailyAt('01:30');