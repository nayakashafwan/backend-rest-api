<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasUlids;

    protected $fillable = [
        'employee_id', 'date', 'shift_id', 'location_id',
        'is_holiday', 'is_overridden', 'override_reason', 'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_holiday' => 'boolean',
            'is_overridden' => 'boolean',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function attendance()
    {
        return $this->hasOne(Attendance::class);
    }
}