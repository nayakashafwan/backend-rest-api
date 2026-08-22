<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Request as LeaveRequest;
use App\Models\Schedule;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class ApprovalWorkflowService
{
    private const TYPES_REQUIRING_HR = ['leave', 'attendance_correction'];

    public function __construct(
        private NotificationDispatcher $notifier,
    ) {
    }

    public function approve(LeaveRequest $leaveRequest, User $approver, ?string $comment = null): LeaveRequest
    {
        $result = DB::transaction(function () use ($leaveRequest, $approver, $comment) {
            $leaveRequest->approvalLogs()->create([
                'approver_id' => $approver->employee->id,
                'action' => 'approve',
                'comment' => $comment,
            ]);

            if ($leaveRequest->status === 'pending') {
                if (in_array($leaveRequest->type, self::TYPES_REQUIRING_HR, true)) {
                    $leaveRequest->update([
                        'status' => 'supervisor_approved',
                        'current_approver_id' => $this->resolveHrApproverId(),
                    ]);

                    return ['request' => $leaveRequest->fresh(), 'event' => 'approved_next_stage'];
                }

                $this->finalizeApproval($leaveRequest);
                return ['request' => $leaveRequest->fresh(), 'event' => 'approved_final'];
            }

            if ($leaveRequest->status === 'supervisor_approved') {
                $this->finalizeApproval($leaveRequest);
                return ['request' => $leaveRequest->fresh(), 'event' => 'approved_final'];
            }

            return ['request' => $leaveRequest->fresh(), 'event' => null];
        });

        if ($result['event']) {
            $this->notifier->notifyRequestStatusChanged($result['request'], $result['event']);
        }

        return $result['request'];
    }

    public function reject(LeaveRequest $leaveRequest, User $approver, string $comment): LeaveRequest
    {
        $updated = DB::transaction(function () use ($leaveRequest, $approver, $comment) {
            $leaveRequest->approvalLogs()->create([
                'approver_id' => $approver->employee->id,
                'action' => 'reject',
                'comment' => $comment,
            ]);

            $leaveRequest->update([
                'status' => 'rejected',
                'current_approver_id' => null,
                'decided_at' => now(),
            ]);

            return $leaveRequest->fresh();
        });

        $this->notifier->notifyRequestStatusChanged($updated, 'rejected');

        return $updated;
    }

    public function cancel(LeaveRequest $leaveRequest): LeaveRequest
    {
        $leaveRequest->update([
            'status' => 'cancelled',
            'current_approver_id' => null,
            'decided_at' => now(),
        ]);

        $updated = $leaveRequest->fresh();

        $this->notifier->notifyRequestStatusChanged($updated, 'cancelled');

        return $updated;
    }

    private function finalizeApproval(LeaveRequest $leaveRequest): void
    {
        $leaveRequest->update([
            'status' => 'approved',
            'current_approver_id' => null,
            'decided_at' => now(),
        ]);

        match ($leaveRequest->type) {
            'leave' => $this->applyLeaveBalance($leaveRequest),
            'shift_swap' => $this->applyShiftSwap($leaveRequest),
            'attendance_correction' => $this->applyAttendanceCorrection($leaveRequest),
            default => null,
        };
    }

    private function applyLeaveBalance(LeaveRequest $leaveRequest): void
    {
        $days = $leaveRequest->start_date->diffInDays($leaveRequest->end_date) + 1;

        $employee = Employee::find($leaveRequest->employee_id);
        $employee->decrement('leave_balance_days', $days);

        // Sesuai PRD §9: status 'leave' pada attendances harus diturunkan dari requests yang approved.
        // firstOrCreate (bukan updateOrCreate) supaya TIDAK menimpa attendance yang sudah ada
        // (misal karyawan tetap masuk darurat di tengah masa cuti).
        $period = CarbonPeriod::create($leaveRequest->start_date, $leaveRequest->end_date);

        foreach ($period as $date) {
            Attendance::firstOrCreate(
                ['employee_id' => $leaveRequest->employee_id, 'date' => $date->toDateString()],
                ['status' => 'leave']
            );
        }
    }

    private function applyShiftSwap(LeaveRequest $leaveRequest): void
    {
        $date = $leaveRequest->start_date->toDateString();

        $requesterSchedule = Schedule::where('employee_id', $leaveRequest->employee_id)->where('date', $date)->first();
        $targetSchedule = Schedule::where('employee_id', $leaveRequest->target_employee_id)->where('date', $date)->first();

        if (! $requesterSchedule || ! $targetSchedule) {
            return;
        }

        $requesterShiftId = $requesterSchedule->shift_id;

        $requesterSchedule->update([
            'shift_id' => $targetSchedule->shift_id,
            'is_overridden' => true,
            'generated_by' => 'manual',
        ]);

        $targetSchedule->update([
            'shift_id' => $requesterShiftId,
            'is_overridden' => true,
            'generated_by' => 'manual',
        ]);
    }

    private function applyAttendanceCorrection(LeaveRequest $leaveRequest): void
    {
        $attendance = Attendance::where('employee_id', $leaveRequest->employee_id)
            ->where('date', $leaveRequest->start_date->toDateString())
            ->first();

        if (! $attendance) {
            return;
        }

        $fields = collect($leaveRequest->metadata ?? [])->only([
            'check_in_at', 'check_out_at', 'break_in_at', 'break_out_at',
            'status', 'late_minutes', 'early_leave_minutes', 'overtime_minutes', 'total_work_minutes',
        ])->toArray();

        if (empty($fields)) {
            return;
        }

        $attendance->update($fields);
    }

    private function resolveHrApproverId(): ?string
    {
        $hrUser = User::role('hr_admin')->orderBy('id')->first();

        return $hrUser?->employee?->id;
    }
}