<?php

namespace App\Http\Resources;

use Illuminate\Http\Request as HttpRequest;
use Illuminate\Http\Resources\Json\JsonResource;

class MeResource extends JsonResource
{
    public function toArray(HttpRequest $request): array
    {
        $employee = $this->employee;

        return [
            'user' => [
                'id' => $this->id,
                'name' => $this->name,
                'email' => $this->email,
                'avatar' => $this->avatar,
                'roles' => $this->getRoleNames(),
            ],
            'employee' => $employee ? [
                'id' => $employee->id,
                'nip' => $employee->nip,
                'full_name' => $employee->full_name,
                'phone' => $employee->phone,
                'address' => $employee->address,
                'department' => $employee->department?->name,
                'position' => $employee->position?->name,
                'status' => $employee->status,
                'hire_date' => $employee->hire_date?->toDateString(),
            ] : null,
            'face_status' => [
                'is_enrolled' => $employee?->isFaceEnrolled() ?? false,
                'has_consent' => $employee?->hasBiometricConsent() ?? false,
                'enrolled_at' => $employee?->face_enrolled_at?->toIso8601String(),
            ],
        ];
    }
}