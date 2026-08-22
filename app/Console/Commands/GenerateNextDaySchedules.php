<?php

namespace App\Console\Commands;

use App\Jobs\GenerateSchedulesJob;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateNextDaySchedules extends Command
{
    protected $signature = 'schedules:generate-next-day';
    protected $description = 'Generate/verifikasi jadwal untuk hari berikutnya (dijalankan otomatis tengah malam)';

    public function handle(): int
    {
        $tomorrow = Carbon::tomorrow()->toDateString();

        GenerateSchedulesJob::dispatch($tomorrow, $tomorrow, null);

        $this->info("Job generate jadwal untuk tanggal {$tomorrow} telah dimasukkan ke antrian.");

        return self::SUCCESS;
    }
}