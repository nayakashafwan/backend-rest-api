<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class Attendance extends Model
{
    use HasUlids;

    protected $appends = ['check_in_photo_url', 'check_out_photo_url'];

    protected $fillable = [
        'employee_id', 'schedule_id', 'location_id', 'date',
        'check_in_at', 'check_in_lat', 'check_in_lng', 'check_in_accuracy_m',
        'check_in_photo_path', 'check_in_photo_hash', 'check_in_face_score', 'check_in_liveness_score',
        'check_out_at', 'check_out_lat', 'check_out_lng', 'check_out_accuracy_m',
        'check_out_photo_path', 'check_out_photo_hash', 'check_out_face_score', 'check_out_liveness_score',
        'break_in_at', 'break_out_at',
        'total_work_minutes', 'late_minutes', 'early_leave_minutes', 'overtime_minutes',
        'status', 'device_fingerprint', 'anomaly_flags',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'break_in_at' => 'datetime',
            'break_out_at' => 'datetime',
            'check_in_lat' => 'decimal:7',
            'check_in_lng' => 'decimal:7',
            'check_out_lat' => 'decimal:7',
            'check_out_lng' => 'decimal:7',
            'device_fingerprint' => 'array',
            'anomaly_flags' => 'array',
        ];
    }

    public function getCheckInPhotoUrlAttribute(): ?string
    {
        if (! $this->check_in_photo_path) {
            return null;
        }

        return URL::temporarySignedRoute('attendance-photos.show', now()->addMinutes(15), [
            'attendance' => $this->id,
            'type' => 'check_in',
        ]);
    }

    public function getCheckOutPhotoUrlAttribute(): ?string
    {
        if (! $this->check_out_photo_path) {
            return null;
        }

        return URL::temporarySignedRoute('attendance-photos.show', now()->addMinutes(15), [
            'attendance' => $this->id,
            'type' => 'check_out',
        ]);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}