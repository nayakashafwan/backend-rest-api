<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FaceEmbedding;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class FaceConsentController extends Controller
{
    public function store(HttpRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', 'EMPLOYEE_NOT_FOUND', [], 422);
        }

        $employee->update(['biometric_consent_at' => now()]);

        return ApiResponse::success([
            'biometric_consent_at' => $employee->biometric_consent_at->toIso8601String(),
        ]);
    }

    public function revoke(HttpRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', 'EMPLOYEE_NOT_FOUND', [], 422);
        }

        DB::transaction(function () use ($employee) {
            // Non-destruktif sesuai PRD §9.5: nonaktifkan embedding, JANGAN hapus baris
            // (purge sungguhan dilakukan job terjadwal terpisah, bukan di sini).
            FaceEmbedding::where('employee_id', $employee->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $employee->update([
                'biometric_consent_at' => null,
                'face_enrolled_at' => null,
            ]);
        });

        return ApiResponse::success([
            'message' => 'Consent biometrik dicabut. Data wajah dinonaktifkan dan akan dihapus permanen sesuai kebijakan retensi.',
        ]);
    }
}