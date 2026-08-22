<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\Schedule;

class SchedulePolicy
{
    /**
     * Menentukan scope apa yang boleh dilihat user: 'all', 'team', 'own', atau null (tidak boleh sama sekali).
     * Dipakai di controller untuk membangun query, bukan untuk keputusan boolean tunggal.
     */
    public function scopeFor($user): ?string
    {
        if ($user->can('schedules.view-all')) {
            return 'all';
        }
        if ($user->can('schedules.view-team')) {
            return 'team';
        }
        if ($user->can('schedules.view-own')) {
            return 'own';
        }
        return null;
    }

    public function viewAny($user): bool
    {
        return $this->scopeFor($user) !== null;
    }

    public function view($user, Schedule $schedule): bool
    {
        $scope = $this->scopeFor($user);

        if ($scope === 'all') {
            return true;
        }
        if ($scope === 'own') {
            return $schedule->employee_id === $user->employee?->id;
        }
        if ($scope === 'team') {
            $subordinateIds = $user->employee?->subordinates()->pluck('id') ?? collect();
            return $subordinateIds->push($user->employee?->id)->contains($schedule->employee_id);
        }
        return false;
    }
}