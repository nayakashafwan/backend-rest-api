<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'user_id', 'nip', 'full_name', 'gender', 'birth_date', 'phone', 'address',
        'department_id', 'position_id', 'hire_date', 'status', 'primary_location_id',
        'rotation_pattern_id', 'supervisor_id', 'photo_path', 'leave_balance_days',

        // Kolom face recognition:
        // Digunakan untuk menyimpan waktu enrollment wajah dan persetujuan biometric.
        // Diisi secara terkontrol melalui FaceConsentController dan FaceEnrollmentService.
        'face_enrolled_at',
        'biometric_consent_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'hire_date' => 'date',

            // Mengubah nilai timestamp face recognition menjadi object Carbon.
            // Digunakan agar dapat memakai method seperti toIso8601String().
            'face_enrolled_at' => 'datetime',
            'biometric_consent_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function primaryLocation()
    {
        return $this->belongsTo(Location::class, 'primary_location_id');
    }

    public function locations()
    {
        return $this->belongsToMany(Location::class, 'employee_locations')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function rotationPattern()
    {
        return $this->belongsTo(RotationPattern::class);
    }

    public function supervisor()
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function subordinates()
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    public function faceEmbeddings()
    {
        return $this->hasMany(FaceEmbedding::class);
    }

    public function activeFaceEmbeddings()
    {
        return $this->faceEmbeddings()->where('is_active', true);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function requests()
    {
        return $this->hasMany(Request::class);
    }

    public function isFaceEnrolled(): bool
    {
        return ! is_null($this->face_enrolled_at);
    }

    public function hasBiometricConsent(): bool
    {
        return ! is_null($this->biometric_consent_at);
    }
}