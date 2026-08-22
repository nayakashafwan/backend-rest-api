<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkAbsentEmployees extends Command
{
    protected $signature = 'attendance:mark-absent';
    protected $description = 'Tandai absent untuk karyawan yang terjadwal hari ini tapi tidak check-in (job akhir hari, sesuai PRD §10)';

    public function handle(): int
    {
        $today = Carbon::today()->toDateString();

        $schedules = Schedule::where('date', $today)
            ->where('is_holiday', false) // hari libur bukan tanggung jawab job ini
            ->get();

        $marked = 0;

        foreach ($schedules as $schedule) {
            // Non-destruktif: kalau sudah ada row attendance apa pun untuk employee+tanggal ini
            // (check-in, atau status lain seperti leave/sick dari proses lain), JANGAN disentuh.
            $existing = Attendance::where('employee_id', $schedule->employee_id)
                ->where('date', $today)
                ->exists();

            if ($existing) {
                continue;
            }

            Attendance::create([
                'employee_id' => $schedule->employee_id,
                'schedule_id' => $schedule->id,
                'location_id' => $schedule->location_id,
                'date' => $today,
                'status' => 'absent',
            ]);

            $marked++;
        }

        $this->info("Selesai. {$marked} karyawan ditandai absent untuk tanggal {$today}.");

        return self::SUCCESS;
    }
}