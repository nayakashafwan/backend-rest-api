<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Storage;

class AttendancePhotoController extends Controller
{
    public function show(string $attendance, string $type)
    {
        if (! in_array($type, ['check_in', 'check_out'], true)) {
            return ApiResponse::error('Tipe foto tidak valid.', ApiErrorCode::VALIDATION_FAILED, [], 422);
        }

        $record = Attendance::find($attendance);
        $path = $type === 'check_in' ? $record?->check_in_photo_path : $record?->check_out_photo_path;

        if (! $record || ! $path) {
            return ApiResponse::error('Foto tidak ditemukan.', ApiErrorCode::NOT_FOUND, [], 404);
        }

        // Cek disk 'local' dulu (foto baru), fallback ke 'public' (foto lama sebelum perubahan ini).
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        return ApiResponse::error('File foto tidak ditemukan di storage.', ApiErrorCode::NOT_FOUND, [], 404);
    }
}