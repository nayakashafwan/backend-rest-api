<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Face\FaceEnrollRequest;
use App\Models\Employee;
use App\Models\FaceEmbedding;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use App\Support\FaceEnrollmentService;
use Illuminate\Http\Request as HttpRequest;

class FaceEnrollmentController extends Controller
{
    public function __construct(private FaceEnrollmentService $enrollmentService)
    {
    }

    public function enrollSelf(FaceEnrollRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', ApiErrorCode::NOT_FOUND, [], 422);
        }

        return $this->processEnrollment($employee, $request);
    }

    public function enrollOthers(FaceEnrollRequest $request, string $id)
    {
        $employee = Employee::findOrFail($id);

        return $this->processEnrollment($employee, $request);
    }

    public function status(HttpRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', ApiErrorCode::NOT_FOUND, [], 422);
        }

        $activeSamples = FaceEmbedding::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->get(['model_version', 'quality_score', 'sample_index']);

        return ApiResponse::success([
            'is_enrolled' => $employee->isFaceEnrolled(),
            'has_consent' => $employee->hasBiometricConsent(),
            'face_enrolled_at' => $employee->face_enrolled_at?->toIso8601String(),
            'active_sample_count' => $activeSamples->count(),
            'model_version' => $activeSamples->first()?->model_version,
            'average_quality' => round((float) $activeSamples->avg('quality_score'), 4),
        ]);
    }

    private function processEnrollment(Employee $employee, FaceEnrollRequest $request)
    {
        try {
            $result = $this->enrollmentService->enroll(
                $employee,
                $request->model_version,
                $request->dimensions,
                $request->samples
            );

            return ApiResponse::success($result, [], 201);
        } catch (\RuntimeException $e) {
            return match ($e->getMessage()) {
                'CONSENT_REQUIRED' => ApiResponse::error(
                    'Persetujuan biometrik diperlukan sebelum enroll wajah.',
                    ApiErrorCode::CONSENT_REQUIRED,
                    [],
                    422
                ),
                'LOW_QUALITY_SAMPLE' => ApiResponse::error(
                    'Semua sampel wajah di bawah standar kualitas minimum.',
                    ApiErrorCode::LOW_QUALITY_SAMPLE,
                    [],
                    422
                ),
                default => ApiResponse::error('Enrollment gagal.', 'FACE_ENROLL_FAILED', [], 422),
            };
        }
    }
}