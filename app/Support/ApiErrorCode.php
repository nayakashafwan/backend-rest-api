<?php

namespace App\Support;

class ApiErrorCode
{
    // Auth
    const INVALID_CREDENTIALS = 'INVALID_CREDENTIALS';
    const REQUIRES_TWO_FACTOR = 'REQUIRES_TWO_FACTOR';
    const INVALID_TWO_FACTOR_CODE = 'INVALID_TWO_FACTOR_CODE';
    const GOOGLE_AUTH_FAILED = 'GOOGLE_AUTH_FAILED';

    // Face & biometrik
    const CONSENT_REQUIRED = 'CONSENT_REQUIRED';
    const FACE_NOT_ENROLLED = 'FACE_NOT_ENROLLED';
    const FACE_MATCH_FAILED = 'FACE_MATCH_FAILED';
    const LIVENESS_FAILED = 'LIVENESS_FAILED';
    const LOW_QUALITY_SAMPLE = 'LOW_QUALITY_SAMPLE';
    const EMPLOYEE_NOT_FOUND = 'EMPLOYEE_NOT_FOUND';

    // Digunakan ketika tidak ditemukan embedding wajah yang masih aktif
    // sehingga proses face matching tidak dapat dilakukan.
    const NO_ACTIVE_EMBEDDING = 'NO_ACTIVE_EMBEDDING';

    // Face Re-enroll

    // Digunakan ketika karyawan sudah memiliki pengajuan re-enroll
    // yang masih berstatus pending sehingga tidak boleh membuat pengajuan baru.
    const REENROLL_ALREADY_PENDING = 'REENROLL_ALREADY_PENDING';

    // Digunakan ketika pengajuan re-enroll sudah pernah diproses
    // sehingga tidak dapat dilakukan approve ulang.
    const REENROLL_ALREADY_PROCESSED = 'REENROLL_ALREADY_PROCESSED';

    // Presensi
    const OUT_OF_GEOFENCE = 'OUT_OF_GEOFENCE';
    const ALREADY_CHECKED_IN = 'ALREADY_CHECKED_IN';

    // Digunakan ketika karyawan sudah melakukan check-out
    // sehingga tidak dapat melakukan check-out kembali.
    const ALREADY_CHECKED_OUT = 'ALREADY_CHECKED_OUT';

    const NOT_CHECKED_IN = 'NOT_CHECKED_IN';

    // Digunakan ketika karyawan mencoba memulai istirahat
    // padahal status istirahat sudah dimulai.
    const BREAK_ALREADY_STARTED = 'BREAK_ALREADY_STARTED';

    // Digunakan ketika karyawan mencoba mengakhiri istirahat
    // tetapi belum pernah memulai istirahat.
    const BREAK_NOT_STARTED = 'BREAK_NOT_STARTED';

    // Digunakan ketika karyawan mencoba mengakhiri istirahat
    // padahal istirahat sudah selesai sebelumnya.
    const BREAK_ALREADY_ENDED = 'BREAK_ALREADY_ENDED';

    const NO_SCHEDULE_TODAY = 'NO_SCHEDULE_TODAY';

    // Pengajuan & Persetujuan

    // Digunakan ketika pengajuan (masih berstatus draft) sudah pernah
    // dikirim/submit sebelumnya sehingga tidak boleh submit ulang.
    const ALREADY_SUBMITTED = 'ALREADY_SUBMITTED';

    // Digunakan ketika karyawan belum memiliki supervisor (supervisor_id kosong)
    // sehingga pengajuan tidak bisa diarahkan ke approver mana pun.
    const NO_SUPERVISOR = 'NO_SUPERVISOR'; 

    // Digunakan ketika approve/reject/cancel dilakukan pada request yang statusnya
    // sudah final (approved/rejected/cancelled) atau tidak sesuai tahap saat ini.
    const INVALID_STATUS_TRANSITION = 'INVALID_STATUS_TRANSITION';

    // Umum
    const FORBIDDEN = 'FORBIDDEN';
    const NOT_FOUND = 'NOT_FOUND';
    const VALIDATION_FAILED = 'VALIDATION_FAILED';
}