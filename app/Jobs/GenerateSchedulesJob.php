<?php

namespace App\Jobs;

use App\Models\Employee;
use App\Support\ScheduleGenerator;
use Carbon\CarbonPeriod;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateSchedulesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
    public string $dateFrom,
    public string $dateTo,
    public ?array $employeeIds = null,
) {
}

    public function handle(ScheduleGenerator $generator): void
    {
        $query = Employee::query()
            ->whereNotNull('rotation_pattern_id')
            ->where('status', 'active'); // keputusan implementasi: karyawan nonaktif tidak digenerate

        if ($this->employeeIds) {
            $query->whereIn('id', $this->employeeIds);
        }

        $query->chunkById(50, function ($employees) use ($generator) {
            $period = CarbonPeriod::create($this->dateFrom, $this->dateTo);

            foreach ($employees as $employee) {
                foreach ($period as $date) {
                   $generator->generateForEmployeeDate($employee, $date);
                }
            }
        });
    }
}