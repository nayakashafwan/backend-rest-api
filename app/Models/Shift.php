<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasUlids;

    protected $fillable = [
        'code', 'name', 'start_time', 'end_time', 'is_cross_day',
        'late_tolerance_minutes', 'early_leave_tolerance_minutes',
        'break_start', 'break_duration_minutes', 'color',
        'expected_work_minutes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_cross_day' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function rotationPatternDays()
    {
        return $this->hasMany(RotationPatternDay::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}