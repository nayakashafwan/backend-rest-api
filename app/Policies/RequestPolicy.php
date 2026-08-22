<?php

namespace App\Policies;

use App\Models\Request as LeaveRequest;

class RequestPolicy
{
    public function scopeFor($user): ?string
    {
        if ($user->can('requests.view-all')) {
            return 'all';
        }
        if ($user->can('requests.view-team')) {
            return 'team';
        }
        if ($user->can('requests.view-own')) {
            return 'own';
        }
        return null;
    }

    public function viewAny($user): bool
    {
        return $this->scopeFor($user) !== null;
    }

    public function view($user, LeaveRequest $leaveRequest): bool
    {
        $scope = $this->scopeFor($user);

        if ($scope === 'all') {
            return true;
        }
        if ($scope === 'own') {
            return $leaveRequest->employee_id === $user->employee?->id;
        }
        if ($scope === 'team') {
            $subordinateIds = $user->employee?->subordinates()->pluck('id') ?? collect();
            return $subordinateIds->push($user->employee?->id)->contains($leaveRequest->employee_id);
        }
        return false;
    }
}