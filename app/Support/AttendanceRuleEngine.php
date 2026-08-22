<?php

namespace App\Support;

use App\Models\Schedule;
use App\Models\Shift;
use Carbon\Carbon;

class AttendanceRuleEngine
{
    /**
     * Hitung status kehadiran & late_minutes saat check-in.
     * PRD §10: present/late berdasarkan shift.start_time + late_tolerance_minutes.
     */
    public function evaluateCheckIn(Carbon $checkInAt, ?Schedule $schedule): array
    {
        if (! $schedule) {
            return ['status' => 'outside_schedule', 'late_minutes' => 0];
        }

        if ($schedule->is_holiday) {
            return ['status' => 'holiday', 'late_minutes' => 0];
        }

        $shift = $schedule->shift;
        $shiftStart = $this->combineDateAndTime($schedule->date, $shift->start_time, $shift->is_cross_day, $checkInAt);
        $toleratedStart = $shiftStart->copy()->addMinutes($shift->late_tolerance_minutes);

        if ($checkInAt->greaterThan($toleratedStart)) {
            // Hitung keterlambatan dalam menit dan bulatkan hasilnya menjadi integer
            $lateMinutes = (int) round($shiftStart->diffInMinutes($checkInAt));

            return ['status' => 'late', 'late_minutes' => $lateMinutes];
        }

        return ['status' => 'present', 'late_minutes' => 0];
    }

    /**
     * Hitung menit kerja, telat pulang, dan lembur saat check-out.
     * PRD §10.
     */
    public function evaluateCheckOut(
        Carbon $checkInAt,
        Carbon $checkOutAt,
        ?Carbon $breakInAt,
        ?Carbon $breakOutAt,
        Shift $shift
    ): array {
        $breakMinutes = $this->calculateBreakMinutes($breakInAt, $breakOutAt, $shift);

        $totalWorkMinutes = max(0, $checkInAt->diffInMinutes($checkOutAt) - $breakMinutes);

        $shiftDate = $checkInAt->copy()->startOfDay();
        $shiftEnd = $this->combineDateAndTime($shiftDate, $shift->end_time, $shift->is_cross_day, $checkInAt, isEnd: true);
        $toleratedEnd = $shiftEnd->copy()->subMinutes($shift->early_leave_tolerance_minutes);

        $earlyLeaveMinutes = $checkOutAt->lessThan($toleratedEnd)
            ? $toleratedEnd->diffInMinutes($checkOutAt)
            : 0;

        $overtimeMinutes = max(0, $totalWorkMinutes - $shift->expected_work_minutes);

        return [
            // Bulatkan hasil perhitungan menit kerja menjadi integer
            'total_work_minutes' => (int) round($totalWorkMinutes),
            'early_leave_minutes' => (int) round($earlyLeaveMinutes),
            'overtime_minutes' => (int) round($overtimeMinutes),
        ];
    }

    private function calculateBreakMinutes(?Carbon $breakInAt, ?Carbon $breakOutAt, Shift $shift): int
    {
        if ($breakInAt && $breakOutAt) {
            return $breakInAt->diffInMinutes($breakOutAt);
        }

        return $shift->break_duration_minutes ?? 0;
    }

    /**
     * Gabungkan tanggal jadwal + jam shift jadi Carbon datetime utuh.
     * Menangani is_cross_day: kalau shift malam (mis. 22:00-06:00),
     * jam akhir otomatis dianggap hari berikutnya. PRD §10: "Tangani is_cross_day dengan benar."
     */
    private function combineDateAndTime(Carbon $date, string $time, bool $isCrossDay, Carbon $reference, bool $isEnd = false): Carbon
    {
        $combined = Carbon::parse($date->toDateString().' '.$time, $reference->timezone);

        if ($isCrossDay && $isEnd) {
            $combined->addDay();
        }

        return $combined;
    }
}