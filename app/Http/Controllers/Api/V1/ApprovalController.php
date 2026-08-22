<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Request as LeaveRequest;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;

class ApprovalController extends Controller
{
    public function inbox(HttpRequest $request)
    {
        $user = $request->user();

        if (! $user->can('requests.approve-supervisor') && ! $user->can('requests.approve-hr')) {
            return ApiResponse::error('Anda tidak berwenang mengakses inbox persetujuan.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        $employee = $user->employee;

        if (! $employee) {
            return ApiResponse::success(['data' => []]);
        }

        $requests = LeaveRequest::with(['employee', 'attachments'])
            ->where('current_approver_id', $employee->id)
            ->orderBy('submitted_at')
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated($requests);
    }
}