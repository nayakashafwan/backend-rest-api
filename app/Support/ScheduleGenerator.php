<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\RotationPattern;
use App\Models\RotationPatternDay;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ScheduleGenerator
{
    /**
     * Generate/update satu row schedule untuk satu karyawan pada satu tanggal.
     * Idempoten: aman dipanggil berulang. Return null bila di-skip.
     */
    public function generateForEmployeeDate(Employee $employee, Carbon $date): ?Schedule
    {
        if (! $employee->rotation_pattern_id) {
            return null; // karyawan tidak punya pola rotasi, tidak ada yang bisa digenerate
        }

        // Jangan timpa row yang sudah di-override manual (wajib sesuai PRD §8.4)
        $existing = Schedule::where('employee_id', $employee->id)
            ->where('date', $date->toDateString())
            ->first();

        if ($existing && $existing->is_overridden) {
            return null;
        }

        $pattern = RotationPattern::find($employee->rotation_pattern_id);

        // Keputusan implementasi (di luar PRD): pattern nonaktif tidak dipakai generate baru.
        if (! $pattern || ! $pattern->is_active) {
            return null;
        }

        $dayIndex = $this->calculateDayIndex($pattern->reference_date, $date, $pattern->cycle_length_days);

        $patternDay = RotationPatternDay::where('rotation_pattern_id', $pattern->id)
            ->where('day_index', $dayIndex)
            ->first();

        if (! $patternDay) {
            // Pattern belum lengkap untuk day_index ini (bukan error fatal, tapi perlu diketahui admin)
            Log::warning("RotationPattern {$pattern->id} tidak punya day_index {$dayIndex} (employee {$employee->id}, tanggal {$date->toDateString()})");
            return null;
        }

        $isHoliday = Holiday::where('date', $date->toDateString())->exists();

        return Schedule::updateOrCreate(
            ['employee_id' => $employee->id, 'date' => $date->toDateString()],
            [
                'shift_id' => $patternDay->shift_id,
                'location_id' => $employee->primary_location_id,
                'is_holiday' => $isHoliday,
                'is_overridden' => false,
                'override_reason' => null,
                'generated_by' => 'auto',
            ]
        );
    }

    /**
     * day_index = (tanggal - reference_date) mod cycle_length_days, sesuai PRD §8.4.
     * Dinormalisasi supaya selalu positif walau tanggal sebelum reference_date.
     */
    private function calculateDayIndex($referenceDate, Carbon $date, int $cycleLength): int
    {
        $reference = Carbon::parse($referenceDate)->startOfDay();
        $target = $date->copy()->startOfDay();

        $diff = $reference->diffInDays($target, false); // positif jika target setelah reference

        return (($diff % $cycleLength) + $cycleLength) % $cycleLength;
    }
}