<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FaceEmbedding;
use App\Models\FaceReenrollRequest;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class FaceReenrollController extends Controller
{
    public function request(HttpRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', ApiErrorCode::NOT_FOUND, [], 422);
        }

        $existingPending = FaceReenrollRequest::where('employee_id', $employee->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            return ApiResponse::error('Anda sudah punya pengajuan re-enroll yang menunggu persetujuan.', 'REENROLL_ALREADY_PENDING', [], 422);
        }

        $activeModelVersion = FaceEmbedding::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->latest('enrolled_at')
            ->value('model_version');

        if (! $activeModelVersion) {
            return ApiResponse::error('Anda belum memiliki data wajah aktif untuk di-re-enroll.', ApiErrorCode::NOT_FOUND, [], 422);
        }

        $reenrollRequest = FaceReenrollRequest::create([
            'employee_id' => $employee->id,
            'reason' => $request->input('reason'),
            'model_version' => $activeModelVersion,
            'status' => 'pending',
        ]);

        return ApiResponse::success($reenrollRequest, [], 201);
    }

    public function approve(HttpRequest $request, string $id)
    {
        $reenrollRequest = FaceReenrollRequest::findOrFail($id);

        if ($reenrollRequest->status !== 'pending') {
            return ApiResponse::error('Pengajuan ini sudah diproses sebelumnya.', 'REENROLL_ALREADY_PROCESSED', [], 422);
        }

        DB::transaction(function () use ($reenrollRequest, $request) {
            // Nonaktifkan hanya embedding dengan model_version yang sama
            FaceEmbedding::where('employee_id', $reenrollRequest->employee_id)
                ->where('model_version', $reenrollRequest->model_version)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $reenrollRequest->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        });

        return ApiResponse::success($reenrollRequest->fresh());
    }
}