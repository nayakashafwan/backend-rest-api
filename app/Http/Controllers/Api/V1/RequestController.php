<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RequestForm\ApprovalActionRequest;
use App\Http\Requests\RequestForm\StoreRequestRequest;
use App\Models\Request as LeaveRequest;
use App\Policies\RequestPolicy;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use App\Support\ApprovalWorkflowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request as HttpRequest;

class RequestController extends Controller
{
    public function store(StoreRequestRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', ApiErrorCode::NOT_FOUND, [], 422);
        }

        $leaveRequest = DB::transaction(function () use ($request, $employee) {
            $leaveRequest = LeaveRequest::create([
                'employee_id' => $employee->id,
                'type' => $request->type,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'reason' => $request->reason,
                'status' => 'draft',
                'target_employee_id' => $request->target_employee_id,
                'metadata' => $request->metadata,
            ]);

            foreach ($request->file('attachments', []) as $file) {
                $path = $file->store('request-attachments', 'local');

                $leaveRequest->attachments()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'size_bytes' => $file->getSize(),
                ]);
            }

            return $leaveRequest;
        });

        return ApiResponse::success($leaveRequest->load('attachments'), [], 201);
    }

    public function submit(HttpRequest $request, string $id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $employee = $request->user()->employee;

        if ($leaveRequest->employee_id !== $employee?->id) {
            return ApiResponse::error('Anda tidak berhak mengirim pengajuan ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        if ($leaveRequest->status !== 'draft') {
            return ApiResponse::error('Pengajuan ini sudah dikirim sebelumnya.', ApiErrorCode::ALREADY_SUBMITTED, [], 422);
        }

        if (! $employee->supervisor_id) {
            return ApiResponse::error('Anda belum memiliki supervisor untuk memproses pengajuan ini.', ApiErrorCode::NO_SUPERVISOR, [], 422);
        }

        $leaveRequest->update([
            'status' => 'pending',
            'current_approver_id' => $employee->supervisor_id,
            'submitted_at' => now(),
        ]);
        
        app(\App\Support\NotificationDispatcher::class)->notifyRequestStatusChanged($leaveRequest->fresh(), 'submitted');
        return ApiResponse::success($leaveRequest->fresh());
    }

    public function index(HttpRequest $request)
    {
        $user = $request->user();
        $scope = app(RequestPolicy::class)->scopeFor($user);

        $query = LeaveRequest::with(['employee', 'attachments']);

        if ($scope === 'team') {
            $subordinateIds = $user->employee?->subordinates()->pluck('id') ?? collect();
            $query->whereIn('employee_id', $subordinateIds->push($user->employee?->id));
        } elseif ($scope === 'own') {
            $query->where('employee_id', $user->employee?->id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $requests = $query->orderByDesc('created_at')->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated($requests);
    }

    public function show(HttpRequest $request, string $id)
    {
        $leaveRequest = LeaveRequest::with(['employee', 'attachments', 'approvalLogs'])->findOrFail($id);

        if (! app(RequestPolicy::class)->view($request->user(), $leaveRequest)) {
            return ApiResponse::error('Anda tidak berhak melihat pengajuan ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        return ApiResponse::success($leaveRequest);
    }

    public function approve(ApprovalActionRequest $request, string $id, ApprovalWorkflowService $workflow)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $user = $request->user();
        $employee = $user->employee;

        if (! in_array($leaveRequest->status, ['pending', 'supervisor_approved'], true)) {
            return ApiResponse::error('Pengajuan ini tidak dalam status yang bisa diproses.', ApiErrorCode::INVALID_STATUS_TRANSITION, [], 422);
        }

        if ($leaveRequest->current_approver_id !== $employee?->id) {
            return ApiResponse::error('Anda bukan approver untuk pengajuan ini saat ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        $requiredPermission = $leaveRequest->status === 'pending' ? 'requests.approve-supervisor' : 'requests.approve-hr';
        if (! $user->can($requiredPermission)) {
            return ApiResponse::error('Anda tidak berwenang menyetujui tahap ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        $updated = $workflow->approve($leaveRequest, $user, $request->comment);

        return ApiResponse::success($updated->load('approvalLogs'));
    }

    public function reject(ApprovalActionRequest $request, string $id, ApprovalWorkflowService $workflow)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $user = $request->user();
        $employee = $user->employee;

        if (! in_array($leaveRequest->status, ['pending', 'supervisor_approved'], true)) {
            return ApiResponse::error('Pengajuan ini tidak dalam status yang bisa diproses.', ApiErrorCode::INVALID_STATUS_TRANSITION, [], 422);
        }

        if ($leaveRequest->current_approver_id !== $employee?->id) {
            return ApiResponse::error('Anda bukan approver untuk pengajuan ini saat ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        $requiredPermission = $leaveRequest->status === 'pending' ? 'requests.approve-supervisor' : 'requests.approve-hr';
        if (! $user->can($requiredPermission)) {
            return ApiResponse::error('Anda tidak berwenang menolak tahap ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        $updated = $workflow->reject($leaveRequest, $user, $request->comment);

        return ApiResponse::success($updated->load('approvalLogs'));
    }

    public function cancel(HttpRequest $request, string $id, ApprovalWorkflowService $workflow)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $employee = $request->user()->employee;

        if ($leaveRequest->employee_id !== $employee?->id) {
            return ApiResponse::error('Anda tidak berhak membatalkan pengajuan ini.', ApiErrorCode::FORBIDDEN, [], 403);
        }

        if (! in_array($leaveRequest->status, ['draft', 'pending', 'supervisor_approved'], true)) {
            return ApiResponse::error('Pengajuan ini sudah final dan tidak bisa dibatalkan.', ApiErrorCode::INVALID_STATUS_TRANSITION, [], 422);
        }

        $updated = $workflow->cancel($leaveRequest);

        return ApiResponse::success($updated);
    }
}