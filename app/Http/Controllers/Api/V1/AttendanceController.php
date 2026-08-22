<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CheckInRequest;
use App\Http\Requests\Attendance\CheckOutRequest;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\Setting;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use App\Support\AttendancePhotoStorage;
use App\Support\AttendanceRuleEngine;
use App\Support\FaceMatchingService;
use App\Support\GeofenceService;
use App\Support\IdempotencyGuard;
use Carbon\Carbon;
use Illuminate\Http\Request as HttpRequest;

class AttendanceController extends Controller
{
    public function __construct(
        private FaceMatchingService $faceMatching,
        private GeofenceService $geofence,
        private AttendanceRuleEngine $ruleEngine,
        private AttendancePhotoStorage $photoStorage,
        private IdempotencyGuard $idempotency,
    ) {
    }

    public function checkIn(CheckInRequest $request)
{
    return $this->idempotency->handle($request, function () use ($request) {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', ApiErrorCode::NOT_FOUND, [], 422);
        }

        $timezone = $employee->primaryLocation?->timezone ?? config('app.timezone');

        // Ambil waktu check-in dari request (UTC) untuk menentukan tanggal attendance
        $checkInAt = $request->filled('captured_at') ? Carbon::parse($request->captured_at) : now();

        // Tentukan tanggal attendance berdasarkan waktu check-in dan timezone lokasi
        $today = $checkInAt->copy()->setTimezone($timezone)->toDateString();

        $existing = Attendance::where('employee_id', $employee->id)->where('date', $today)->first();
        if ($existing && $existing->check_in_at) {
            return ApiResponse::error('Anda sudah check-in hari ini.', ApiErrorCode::ALREADY_CHECKED_IN, [], 422);
        }

        if (! $employee->hasBiometricConsent() || ! $employee->isFaceEnrolled()) {
            return ApiResponse::error('Wajah belum terdaftar atau consent belum diberikan.', ApiErrorCode::FACE_NOT_ENROLLED, [], 422);
        }

        $livenessThreshold = (float) Setting::getValue('liveness_threshold', 0.90);
        $anomalyFlags = [];

        if ($request->liveness_score < $livenessThreshold) {
            return ApiResponse::error('Verifikasi liveness gagal, silakan coba lagi.', ApiErrorCode::LIVENESS_FAILED, [], 422);
        }

        $matchResult = $this->faceMatching->match($employee, $request->embedding, $request->model_version);
        if (! $matchResult['matched']) {
            return ApiResponse::error('Wajah tidak cocok dengan data terdaftar.', ApiErrorCode::FACE_MATCH_FAILED, [], 422);
        }

        $allowedLocations = $employee->locations;
        if ($employee->primaryLocation) {
            $allowedLocations->push($employee->primaryLocation);
        }

        $schedule = Schedule::with('shift', 'location')
            ->where('employee_id', $employee->id)
            ->where('date', $today)
            ->first();

        if ($schedule && $schedule->location) {
            $allowedLocations->push($schedule->location);
        }

        $geofenceResult = $this->geofence->isWithinAnyLocation($request->latitude, $request->longitude, $allowedLocations);
        if (! $geofenceResult['valid']) {
            return ApiResponse::error('Anda berada di luar area lokasi kerja.', ApiErrorCode::OUT_OF_GEOFENCE, [], 422);
        }

        $deviceFingerprint = $request->input('device_fingerprint', []);
        if (($deviceFingerprint['mock_location'] ?? false) === true) {
            $anomalyFlags[] = 'mock_location';
        }

        if ($request->accuracy_m && $request->accuracy_m > 50) {
            $anomalyFlags[] = 'poor_gps_accuracy';
        }

        $evaluation = $this->ruleEngine->evaluateCheckIn($checkInAt, $schedule);

        $photoResult = $this->photoStorage->store($request);
        $photoPath = $photoResult['path'] ?? null;
        $photoHash = $photoResult['hash'] ?? null;

    if ($photoHash) {
        $isDuplicate = Attendance::where('check_in_photo_hash', $photoHash)
        ->orWhere('check_out_photo_hash', $photoHash)
        ->exists();

    if ($isDuplicate) {
        $anomalyFlags[] = 'duplicate_photo_hash';
    }
}

        $attendance = DB::transaction(function () use ($employee, $today, $schedule, $geofenceResult, $checkInAt, $request, $photoPath,  $photoHash ,$matchResult, $evaluation, $deviceFingerprint, $anomalyFlags) {
            $attendance = Attendance::updateOrCreate(
                ['employee_id' => $employee->id, 'date' => $today],
                [
                    'schedule_id' => $schedule?->id,
                    'location_id' => $geofenceResult['location_id'],
                    'check_in_at' => $checkInAt,
                    'check_in_lat' => $request->latitude,
                    'check_in_lng' => $request->longitude,
                    'check_in_accuracy_m' => $request->accuracy_m,
                    'check_in_photo_path' => $photoPath,
                    'check_in_photo_hash' => $photoHash,
                    'check_in_face_score' => $matchResult['score'],
                    'check_in_liveness_score' => $request->liveness_score,
                    'status' => $evaluation['status'],
                    'late_minutes' => $evaluation['late_minutes'],
                    'device_fingerprint' => $deviceFingerprint,
                    'anomaly_flags' => $anomalyFlags,
                ]
            );

            activity()
                ->causedBy($request->user())
                ->performedOn($attendance)
                ->withProperties(['anomaly_flags' => $anomalyFlags, 'status' => $evaluation['status']])
                ->log('check-in');

            return $attendance;
        });

        return ApiResponse::success([
            'id' => $attendance->id,
            'status' => $attendance->status,
            'late_minutes' => $attendance->late_minutes,
            'check_in_at' => $attendance->check_in_at->toIso8601String(),
        ], [], 201);
    });
}
    public function checkOut(CheckOutRequest $request)
{
    return $this->idempotency->handle($request, function () use ($request) {
        $employee = $request->user()->employee;

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->orderByDesc('check_in_at')
            ->first();

        if (! $attendance) {
            return ApiResponse::error('Anda belum check-in atau sudah check-out.', ApiErrorCode::NOT_CHECKED_IN, [], 422);
        }

        $livenessThreshold = (float) Setting::getValue('liveness_threshold', 0.90);
        if ($request->liveness_score < $livenessThreshold) {
            return ApiResponse::error('Verifikasi liveness gagal, silakan coba lagi.', ApiErrorCode::LIVENESS_FAILED, [], 422);
        }

        $matchResult = $this->faceMatching->match($employee, $request->embedding, $request->model_version);
        if (! $matchResult['matched']) {
            return ApiResponse::error('Wajah tidak cocok dengan data terdaftar.', ApiErrorCode::FACE_MATCH_FAILED, [], 422);
        }

        $checkOutAt = $request->filled('captured_at') ? Carbon::parse($request->captured_at) : now();

        $photoResult = $this->photoStorage->store($request);
        $photoPath = $photoResult['path'] ?? null;
        $photoHash = $photoResult['hash'] ?? null;

        $anomalyFlags = $attendance->anomaly_flags ?? [];

        if ($photoHash) {
            $isDuplicate = Attendance::where('check_in_photo_hash', $photoHash)
                ->orWhere('check_out_photo_hash', $photoHash)
                ->exists();

            if ($isDuplicate) {
                $anomalyFlags = array_values(array_unique([...$anomalyFlags, 'duplicate_photo_hash']));
            }
        }

        $minutes = ['total_work_minutes' => null, 'early_leave_minutes' => 0, 'overtime_minutes' => 0];

        if ($attendance->schedule && $attendance->schedule->shift) {
            $minutes = $this->ruleEngine->evaluateCheckOut(
                Carbon::parse($attendance->check_in_at),
                $checkOutAt,
                $attendance->break_in_at ? Carbon::parse($attendance->break_in_at) : null,
                $attendance->break_out_at ? Carbon::parse($attendance->break_out_at) : null,
                $attendance->schedule->shift
            );
        }

        $attendance->update([
            'check_out_at' => $checkOutAt,
            'check_out_lat' => $request->latitude,
            'check_out_lng' => $request->longitude,
            'check_out_accuracy_m' => $request->accuracy_m,
            'check_out_photo_path' => $photoPath,
            'check_out_photo_hash' => $photoHash,
            'check_out_face_score' => $matchResult['score'],
            'check_out_liveness_score' => $request->liveness_score,
            'total_work_minutes' => $minutes['total_work_minutes'],
            'early_leave_minutes' => $minutes['early_leave_minutes'],
            'overtime_minutes' => $minutes['overtime_minutes'],
            'anomaly_flags' => $anomalyFlags,
        ]);

        activity()->causedBy($request->user())->performedOn($attendance)->log('check-out');

        return ApiResponse::success([
            'id' => $attendance->id,
            'check_out_at' => $attendance->check_out_at->toIso8601String(),
            'total_work_minutes' => $attendance->total_work_minutes,
            'early_leave_minutes' => $attendance->early_leave_minutes,
            'overtime_minutes' => $attendance->overtime_minutes,
        ]);
    });
}
    public function breakIn(HttpRequest $request)
{
    $employee = $request->user()->employee;

    $attendance = Attendance::where('employee_id', $employee->id)
        ->whereNotNull('check_in_at')
        ->whereNull('check_out_at')
        ->orderByDesc('check_in_at')
        ->first();

    if (! $attendance) {
        return ApiResponse::error('Anda belum check-in atau sesi presensi sudah ditutup.', ApiErrorCode::NOT_CHECKED_IN, [], 422);
    }

    if ($attendance->break_in_at) {
        return ApiResponse::error('Istirahat sudah dimulai.', ApiErrorCode::BREAK_ALREADY_STARTED, [], 422);
    }

    $attendance->update(['break_in_at' => now()]);

    return ApiResponse::success(['break_in_at' => $attendance->break_in_at->toIso8601String()]);
}

    public function breakOut(HttpRequest $request)
{
    $employee = $request->user()->employee;

    $attendance = Attendance::where('employee_id', $employee->id)
        ->whereNotNull('check_in_at')
        ->whereNull('check_out_at')
        ->orderByDesc('check_in_at')
        ->first();

    if (! $attendance || ! $attendance->break_in_at) {
        return ApiResponse::error('Anda belum memulai istirahat.', ApiErrorCode::BREAK_NOT_STARTED, [], 422);
    }

    if ($attendance->break_out_at) {
        return ApiResponse::error('Istirahat sudah selesai.', ApiErrorCode::BREAK_ALREADY_ENDED, [], 422);
    }

    $attendance->update(['break_out_at' => now()]);

    return ApiResponse::success(['break_out_at' => $attendance->break_out_at->toIso8601String()]);
}

    public function today(HttpRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', ApiErrorCode::NOT_FOUND, [], 422);
        }

        $timezone = $employee->primaryLocation?->timezone ?? config('app.timezone');
        $today = Carbon::now($timezone)->toDateString();

        $attendance = Attendance::where('employee_id', $employee->id)->where('date', $today)->first();
        $schedule = Schedule::with('shift', 'location')
            ->where('employee_id', $employee->id)
            ->where('date', $today)
            ->first();

        return ApiResponse::success([
            'attendance' => $attendance,
            'schedule' => $schedule,
            'allowed_locations' => $employee->locations()->get(['locations.id', 'name', 'latitude', 'longitude', 'radius_meters']),
        ]);
    }

    public function index(HttpRequest $request)
    {
        $user = $request->user();
        $query = Attendance::with('employee', 'schedule.shift');

        if ($user->can('attendance.view-all')) {
            //
        } elseif ($user->can('attendance.view-team')) {
            $subordinateIds = $user->employee?->subordinates()->pluck('id') ?? collect();
            $query->whereIn('employee_id', $subordinateIds->push($user->employee?->id));
        } else {
            $query->where('employee_id', $user->employee?->id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }

        $attendances = $query->orderByDesc('date')->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated($attendances);
    }

    // SESUDAH:
    public function correct(HttpRequest $request, string $id)
    {
        $attendance = Attendance::findOrFail($id);
        $user = $request->user();

        if (! $user->can('attendance.view-all')) {
            $subordinateIds = $user->employee?->subordinates()->pluck('id') ?? collect();
            $allowedIds = $subordinateIds->push($user->employee?->id);

            if (! $allowedIds->contains($attendance->employee_id)) {
                return ApiResponse::error('Anda tidak berwenang mengoreksi presensi karyawan ini.', ApiErrorCode::FORBIDDEN, [], 403);
            }
        }
        $before = $attendance->only(['check_in_at', 'check_out_at', 'status', 'late_minutes']);
        $attendance->update($request->only([
            'check_in_at', 'check_out_at', 'break_in_at', 'break_out_at',
            'status', 'late_minutes', 'early_leave_minutes', 'overtime_minutes', 'total_work_minutes',
        ]));

        activity()
            ->causedBy($request->user())
            ->performedOn($attendance)
            ->withProperties(['before' => $before, 'after' => $attendance->only(['check_in_at', 'check_out_at', 'status', 'late_minutes'])])
            ->log('attendance-corrected');

                return ApiResponse::success($attendance->fresh());
    }
}