<?php

namespace App\Support;

use App\Models\Attendance;
use Illuminate\Support\Collection;

class ReportQueryBuilder
{
    public function resolveScope($user): ?string
    {
        if ($user->can('reports.view-all')) {
            return 'all';
        }
        if ($user->can('reports.view-team')) {
            return 'team';
        }
        if ($user->can('reports.view-personal')) {
            return 'personal';
        }
        return null;
    }

    public function attendanceRows($user, array $filters): Collection
    {
        $query = $this->baseQuery($user, $filters);

        return $query
            ->select('attendances.employee_id', 'employees.full_name', 'employees.nip')
            ->selectRaw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as total_present")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as total_late")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as total_absent")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END) as total_leave")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'sick' THEN 1 ELSE 0 END) as total_sick")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'wfh' THEN 1 ELSE 0 END) as total_wfh")
            ->selectRaw('SUM(attendances.late_minutes) as total_late_minutes')
            ->selectRaw('SUM(attendances.overtime_minutes) as total_overtime_minutes')
            ->selectRaw('SUM(attendances.total_work_minutes) as total_work_minutes')
            ->groupBy('attendances.employee_id', 'employees.full_name', 'employees.nip')
            ->orderBy('employees.full_name')
            ->get();
    }

    public function summaryRow($user, array $filters)
    {
        $query = $this->baseQuery($user, $filters);

        return $query
            ->selectRaw('COUNT(DISTINCT attendances.employee_id) as total_employees')
            ->selectRaw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as total_present")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as total_late")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as total_absent")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END) as total_leave")
            ->selectRaw("SUM(CASE WHEN attendances.status = 'sick' THEN 1 ELSE 0 END) as total_sick")
            ->selectRaw('SUM(attendances.late_minutes) as total_late_minutes')
            ->selectRaw('SUM(attendances.overtime_minutes) as total_overtime_minutes')
            ->first();
    }

    private function baseQuery($user, array $filters)
    {
        $scope = $this->resolveScope($user);

        $query = Attendance::query()
            ->join('employees', 'employees.id', '=', 'attendances.employee_id')
            ->whereBetween('attendances.date', [$filters['date_from'], $filters['date_to']]);

        if ($scope === 'team') {
            $subordinateIds = $user->employee?->subordinates()->pluck('id') ?? collect();
            $query->whereIn('attendances.employee_id', $subordinateIds->push($user->employee?->id));
        } elseif ($scope === 'personal') {
            $query->where('attendances.employee_id', $user->employee?->id);
        }

        if (! empty($filters['department_id'])) {
            $query->where('employees.department_id', $filters['department_id']);
        }
        if (! empty($filters['employee_id'])) {
            $query->where('attendances.employee_id', $filters['employee_id']);
        }

        return $query;
    }
}