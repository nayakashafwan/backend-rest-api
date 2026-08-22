<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use App\Support\ReportQueryBuilder;
use Illuminate\Http\Request as HttpRequest;

class ReportController extends Controller
{
    public function __construct(private ReportQueryBuilder $reportBuilder)
    {
    }

    public function attendance(HttpRequest $request)
    {
        $user = $request->user();

        if (! $this->reportBuilder->resolveScope($user)) {
            return ApiResponse::error('Anda tidak berwenang mengakses laporan ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        if (! $request->filled('date_from') || ! $request->filled('date_to')) {
            return ApiResponse::error('date_from dan date_to wajib diisi.', ApiErrorCode::VALIDATION_FAILED, [], 422);
        }

        $rows = $this->reportBuilder->attendanceRows($user, $request->only(['date_from', 'date_to', 'department_id', 'employee_id']));

        return ApiResponse::success($rows);
    }

    public function summary(HttpRequest $request)
    {
        $user = $request->user();

        if (! $this->reportBuilder->resolveScope($user)) {
            return ApiResponse::error('Anda tidak berwenang mengakses laporan ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        if (! $request->filled('date_from') || ! $request->filled('date_to')) {
            return ApiResponse::error('date_from dan date_to wajib diisi.', ApiErrorCode::VALIDATION_FAILED, [], 422);
        }

        $summary = $this->reportBuilder->summaryRow($user, $request->only(['date_from', 'date_to', 'department_id']));

        return ApiResponse::success($summary);
    }
}