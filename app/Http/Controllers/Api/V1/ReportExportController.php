<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessReportExportJob;
use App\Models\ReportExport;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Storage;

class ReportExportController extends Controller
{
    public function store(HttpRequest $request)
    {
        $request->validate([
            'report_type' => ['required', 'in:attendance,summary'],
            'format' => ['required', 'in:xlsx,pdf'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $export = ReportExport::create([
            'user_id' => $request->user()->id,
            'report_type' => $request->report_type,
            'format' => $request->input('format'),
            'filters' => $request->only(['date_from', 'date_to', 'department_id', 'employee_id']),
            'status' => 'processing',
        ]);

        ProcessReportExportJob::dispatch($export->id);

        return ApiResponse::success(['id' => $export->id, 'status' => $export->status], [], 202);
    }

    public function show(HttpRequest $request, string $id)
    {
        $export = ReportExport::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (! $export) {
            return ApiResponse::error('Export tidak ditemukan.', ApiErrorCode::NOT_FOUND, [], 404);
        }

        return ApiResponse::success($export);
    }

    public function download(HttpRequest $request, string $id)
    {
        $export = ReportExport::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (! $export) {
            return ApiResponse::error('Export tidak ditemukan.', ApiErrorCode::NOT_FOUND, [], 404);
        }

        if ($export->status !== 'completed') {
            return ApiResponse::error('File belum siap diunduh.', ApiErrorCode::VALIDATION_FAILED, [], 422);
        }

        return Storage::disk('local')->download($export->file_path);
    }
}