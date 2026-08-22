<?php

namespace App\Console\Commands;

use App\Models\Employee;
use Illuminate\Console\Command;

class ResetAnnualLeaveBalance extends Command
{
    protected $signature = 'leave:reset-annual-balance';
    protected $description = 'Reset leave_balance_days tahunan untuk semua karyawan aktif (dijalankan otomatis 1 Januari, sesuai PRD §10)';

    /** Keputusan implementasi (PRD §10 hanya bilang "sesuai kebijakan", tidak merinci angka). */
    private const ANNUAL_LEAVE_DAYS = 12;

    public function handle(): int
    {
        $affected = Employee::where('status', 'active')
            ->update(['leave_balance_days' => self::ANNUAL_LEAVE_DAYS]);

        $this->info("Selesai. {$affected} karyawan aktif direset saldo cutinya ke ".self::ANNUAL_LEAVE_DAYS." hari.");

        return self::SUCCESS;
    }
}