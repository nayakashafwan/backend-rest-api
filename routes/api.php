<?php

// Import controller yang digunakan untuk menangani setiap endpoint API
use App\Http\Controllers\Api\V1\ReportExportController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\PositionController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\HolidayController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ApprovalController;
use App\Http\Controllers\Api\V1\RequestController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AttendancePhotoController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\FaceConsentController;
use App\Http\Controllers\Api\V1\FaceEnrollmentController;
use App\Http\Controllers\Api\V1\FaceReenrollController; // Controller untuk pengajuan dan persetujuan re-enroll wajah
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\ShiftController; // Controller untuk CRUD data shift kerja (M4)
use App\Http\Controllers\Api\V1\RotationPatternController; // Controller untuk CRUD pola rotasi shift (M4)

use Illuminate\Support\Facades\Route;


// Semua route menggunakan prefix /api/v1
// Digunakan untuk versioning API agar mudah dikembangkan di masa depan
Route::prefix('v1')->group(function () {


    // ==============================
    // AUTHENTICATION PUBLIC ROUTES
    // ==============================
    // Endpoint ini dapat diakses tanpa token
    // Menggunakan rate limit 5 request per menit untuk mencegah brute force attack
    // Sesuai PRD §11 Security
    Route::middleware('throttle:5,1')->group(function () {

        // Login menggunakan email dan password
        Route::post('/auth/login', [AuthController::class, 'login']);

        // Verifikasi kode Two Factor Authentication (2FA)
        Route::post('/auth/two-factor/verify', [AuthController::class, 'verifyTwoFactor']);

        // Login menggunakan akun Google
        Route::post('/auth/google', [AuthController::class, 'loginWithGoogle']);

    });


    // ==============================
    // ATTENDANCE PHOTO (SIGNED URL)
    // ==============================
    // Endpoint ini SENGAJA diletakkan di luar grup 'auth:sanctum' karena
    // signed URL adalah mekanisme otentikasinya sendiri: link sudah
    // dikriptografi dan berumur pendek, sehingga tidak memerlukan Bearer
    // token tambahan. Ini memungkinkan URL dibuka langsung lewat
    // <img src="..."> dari aplikasi mobile tanpa perlu inject header
    // Authorization (yang tidak bisa dikirim oleh tag <img> biasa).
    Route::get('/attendance-photos/{attendance}/{type}', [AttendancePhotoController::class, 'show'])
        ->name('attendance-photos.show')
        ->middleware('signed');


    // ==============================
    // AUTHENTICATED ROUTES
    // ==============================
    // Semua endpoint di dalam group ini membutuhkan token Sanctum
    // User harus melakukan login terlebih dahulu
    Route::middleware('auth:sanctum')->group(function () {


        // ==============================
        // LOGOUT MANAGEMENT
        // ==============================

        // Logout dari device/token saat ini
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Logout semua device yang sedang login
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);



        // ==============================
        // USER PROFILE
        // ==============================

        // Mengambil data profile user yang sedang login
        Route::get('/me', [MeController::class, 'show']);

        // Mengubah data profile user
        Route::put('/me', [MeController::class, 'update']);



        // ==============================
        // DEVICE TOKEN MANAGEMENT
        // ==============================

        // Menyimpan token device untuk kebutuhan push notification
        Route::post('/devices', [DeviceTokenController::class, 'store']);

        // Menghapus token device tertentu
        Route::delete('/devices/{token}', [DeviceTokenController::class, 'destroy']);



        // ==============================
        // MASTER DATA
        // ==============================
        // Endpoint untuk mengambil data referensi sistem

        // Mengambil daftar department
        // Department
        Route::get('/departments', [DepartmentController::class, 'index']); // sudah ada dari MasterDataController, GANTI ke ini
        Route::post('/departments', [DepartmentController::class, 'store'])->middleware('can:departments.manage');
        Route::get('/departments/{department}', [DepartmentController::class, 'show']);
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->middleware('can:departments.manage');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->middleware('can:departments.manage');

        // Position
        Route::get('/positions', [PositionController::class, 'index']); // GANTI ke ini
        Route::post('/positions', [PositionController::class, 'store'])->middleware('can:positions.manage');
        Route::get('/positions/{position}', [PositionController::class, 'show']);
        Route::put('/positions/{position}', [PositionController::class, 'update'])->middleware('can:positions.manage');
        Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->middleware('can:positions.manage');

        // Location
        Route::get('/locations', [LocationController::class, 'index']); // GANTI ke ini
        Route::post('/locations', [LocationController::class, 'store'])->middleware('can:locations.manage');
        Route::get('/locations/{location}', [LocationController::class, 'show']);
        Route::put('/locations/{location}', [LocationController::class, 'update'])->middleware('can:locations.manage');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->middleware('can:locations.manage');

        // Holiday (baru sama sekali, belum pernah ada route-nya)
        Route::get('/holidays', [HolidayController::class, 'index']);
        Route::post('/holidays', [HolidayController::class, 'store'])->middleware('can:holidays.manage');
        Route::get('/holidays/{holiday}', [HolidayController::class, 'show']);
        Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])->middleware('can:holidays.manage');
        Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->middleware('can:holidays.manage');
        
        // Catatan: route GET /shifts dipindahkan ke blok SHIFT MANAGEMENT di bawah
        // (sekarang dilayani ShiftController::index(), bukan MasterDataController lagi)



        // ==============================
        // EMPLOYEE MANAGEMENT
        // ==============================
        // CRUD data karyawan
        // Menggunakan permission Spatie untuk membatasi akses user

        // Menampilkan seluruh data karyawan
        // Membutuhkan permission employees.view
        Route::get('/employees', [EmployeeController::class, 'index'])
            ->middleware('can:employees.view');

        // Menambahkan data karyawan baru
        // Membutuhkan permission employees.create
        Route::post('/employees', [EmployeeController::class, 'store'])
            ->middleware('can:employees.create');

        // Menampilkan detail satu karyawan berdasarkan ID/ULID
        Route::get('/employees/{employee}', [EmployeeController::class, 'show']);

        // Mengubah data karyawan
        // Membutuhkan permission employees.update
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])
            ->middleware('can:employees.update');

        // Menghapus data karyawan
        // Membutuhkan permission employees.delete
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])
            ->middleware('can:employees.delete');



        // ==============================
        // FACE RECOGNITION MANAGEMENT
        // ==============================

        // Menyimpan persetujuan penggunaan data wajah dari employee
        Route::post('/face/consent', [FaceConsentController::class, 'store']);

        // Enrollment wajah untuk diri sendiri
        // Membutuhkan permission face.enroll-self
        Route::post('/face/enroll', [FaceEnrollmentController::class, 'enrollSelf'])
            ->middleware('can:face.enroll-self');

        // Enrollment wajah untuk employee lain
        // Membutuhkan permission face.enroll-others
        Route::post('/employees/{id}/face/enroll', [FaceEnrollmentController::class, 'enrollOthers'])
            ->middleware('can:face.enroll-others');

        // Mengecek status enrollment wajah user
        Route::get('/face/status', [FaceEnrollmentController::class, 'status']);



        // ==============================
        // FACE RE-ENROLL MANAGEMENT
        // ==============================

        // Mengajukan permintaan re-enroll wajah
        // Membutuhkan permission face.enroll-self
        // Digunakan ketika employee perlu melakukan enrollment ulang
        Route::post('/face/re-enroll/request', [FaceReenrollController::class, 'request'])
            ->middleware('can:face.enroll-self');

        // Menyetujui permintaan re-enroll wajah
        // Membutuhkan permission face.re-enroll-approve
        // Saat disetujui, embedding lama dinonaktifkan dan tidak dihapus untuk kebutuhan audit
        Route::post('/face/re-enroll/{id}/approve', [FaceReenrollController::class, 'approve'])
            ->middleware('can:face.re-enroll-approve');



        // ==============================
        // SHIFT MANAGEMENT (M4)
        // ==============================
        // CRUD data shift kerja. Delete bersifat non-destruktif (nonaktifkan, bukan hapus baris),
        // karena shift masih bisa dirujuk oleh schedules & rotation_pattern_days lama.

        // Menampilkan daftar shift (default hanya yang aktif; ?include_inactive=1 untuk semua)
        Route::get('/shifts', [ShiftController::class, 'index']);

        // Menambahkan shift baru
        // Membutuhkan permission shifts.manage
        Route::post('/shifts', [ShiftController::class, 'store'])
            ->middleware('can:shifts.manage');

        // Menampilkan detail satu shift
        Route::get('/shifts/{shift}', [ShiftController::class, 'show']);

        // Mengubah data shift
        // Membutuhkan permission shifts.manage
        Route::put('/shifts/{shift}', [ShiftController::class, 'update'])
            ->middleware('can:shifts.manage');

        // Menonaktifkan shift (bukan hapus, demi non-destruktif terhadap data terkait)
        // Membutuhkan permission shifts.manage
        Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy'])
            ->middleware('can:shifts.manage');



        // ==============================
        // ROTATION PATTERN MANAGEMENT (M4)
        // ==============================
        // CRUD pola rotasi shift beserta rotation_pattern_days (nested dalam satu request).
        // Dipakai sebagai acuan ScheduleGenerator untuk generate jadwal karyawan.

        // Menampilkan daftar rotation pattern beserta hari-harinya
        Route::get('/rotation-patterns', [RotationPatternController::class, 'index']);

        // Menambahkan rotation pattern baru beserta daftar hari (days)
        // Membutuhkan permission rotation-patterns.manage
        Route::post('/rotation-patterns', [RotationPatternController::class, 'store'])
            ->middleware('can:rotation-patterns.manage');

        // Menampilkan detail satu rotation pattern beserta hari-harinya
        Route::get('/rotation-patterns/{rotationPattern}', [RotationPatternController::class, 'show']);

        // Mengubah rotation pattern; bila field 'days' dikirim, seluruh hari lama diganti baru
        // Membutuhkan permission rotation-patterns.manage
        Route::put('/rotation-patterns/{rotationPattern}', [RotationPatternController::class, 'update'])
            ->middleware('can:rotation-patterns.manage');

        // Menonaktifkan rotation pattern (bukan hapus, agar riwayat karyawan tetap valid)
        // Membutuhkan permission rotation-patterns.manage
        Route::delete('/rotation-patterns/{rotationPattern}', [RotationPatternController::class, 'destroy'])
            ->middleware('can:rotation-patterns.manage');
        
        // ==============================
        // SCHEDULE MANAGEMENT (M4)
        // ==============================
        // Endpoint untuk melihat jadwal kerja berdasarkan hak akses user.
        // Employee hanya dapat melihat jadwal sendiri.
        // Supervisor dapat melihat jadwal sendiri dan bawahan.
        // Hak akses diatur melalui SchedulePolicy.

        // Melihat jadwal milik user yang sedang login
        Route::get('/schedules/me', [ScheduleController::class, 'me'])
            ->middleware('can:viewAny,App\Models\Schedule');

        // Melihat daftar jadwal sesuai hak akses
        Route::get('/schedules', [ScheduleController::class, 'index'])
            ->middleware('can:viewAny,App\Models\Schedule');

        // ==============================
        // ATTENDANCE MANAGEMENT
        // ==============================
        // Endpoint untuk proses presensi harian (check-in, check-out,
        // istirahat, koreksi, dan melihat riwayat presensi)

        // Mengambil data presensi hari ini beserta jadwal kerja
        // Membutuhkan permission attendance.view-own
        Route::get('/attendance/today', [AttendanceController::class, 'today'])
            ->middleware('can:attendance.view-own');

        // Melakukan check-in
        // Membutuhkan permission attendance.check-in
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])
        ->middleware(['can:attendance.check-in', 'throttle:10,1']);

        // Melakukan check-out
        // Membutuhkan permission attendance.check-in
        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])
        ->middleware(['can:attendance.check-in', 'throttle:10,1']);

        // Memulai waktu istirahat
        // Membutuhkan permission attendance.check-in
        Route::post('/attendance/break-in', [AttendanceController::class, 'breakIn'])
        ->middleware(['can:attendance.check-in', 'throttle:10,1']);

        // Mengakhiri waktu istirahat
        // Membutuhkan permission attendance.check-in
        Route::post('/attendance/break-out', [AttendanceController::class, 'breakOut'])
        ->middleware(['can:attendance.check-in', 'throttle:10,1']);

        // Melihat daftar presensi
        // Hak akses (view-own, view-team, view-all) diperiksa di dalam controller
        Route::get('/attendance', [AttendanceController::class, 'index']);

        // Melakukan koreksi data presensi
        // Membutuhkan permission attendance.correct
        Route::post('/attendance/{id}/correct', [AttendanceController::class, 'correct'])
            ->middleware('can:attendance.correct');

        //schedule request
        Route::post('/schedules/generate', [ScheduleController::class, 'generate'])
            ->middleware('can:schedules.generate');
        
        //schedule update request
        Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])
            ->middleware('can:schedules.manage');

        //RequestController
        Route::post('/requests', [RequestController::class, 'store'])
           ->middleware('can:requests.create');

        Route::post('/requests/{id}/submit', [RequestController::class, 'submit'])
           ->middleware('can:requests.create');
       // m5
        Route::get('/requests', [RequestController::class, 'index'])
           ->middleware('can:viewAny,App\Models\Request');

        Route::get('/requests/{id}', [RequestController::class, 'show'])
           ->middleware('can:viewAny,App\Models\Request');

        Route::get('/approvals/inbox', [ApprovalController::class, 'inbox']);

        //approval
        Route::post('/requests/{id}/approve', [RequestController::class, 'approve'])
           ->middleware('can:requests.approve-supervisor')
           ->name('requests.approve');

        Route::post('/requests/{id}/reject', [RequestController::class, 'reject'])
           ->middleware('can:requests.approve-supervisor')
           ->name('requests.reject');

        Route::post('/requests/{id}/cancel', [RequestController::class, 'cancel'])
          ->middleware('can:requests.cancel');
        
        // notificationcontroller
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

        //SettingControlller
        Route::get('/settings', [SettingController::class, 'index'])
        ->middleware('can:system.settings');

        Route::put('/settings', [SettingController::class, 'update'])
        ->middleware('can:system.settings');

        //Audit Controller
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
         ->middleware('can:system.audit-log');

        //Report Controller
        Route::get('/reports/attendance', [ReportController::class, 'attendance']);
        Route::get('/reports/summary', [ReportController::class, 'summary']);

        //Report ExportController
        Route::post('/reports/export', [ReportExportController::class, 'store'])
        ->middleware('can:reports.export');

        Route::get('/reports/export/{id}', [ReportExportController::class, 'show']);
        Route::get('/reports/export/{id}/download', [ReportExportController::class, 'download']);

        //FaceConsentRevoke
        Route::post('/face/consent/revoke', [FaceConsentController::class, 'revoke']);
    });
});