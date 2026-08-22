<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nip' => ['sometimes', 'string', 'max:50', Rule::unique('employees', 'nip')->ignore($this->route('employee'))],
            'full_name' => ['sometimes', 'string', 'max:255'],
            'gender' => ['sometimes', 'in:M,F'],
            'birth_date' => ['sometimes', 'nullable', 'date'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'department_id' => ['sometimes', 'exists:departments,id'],
            'position_id' => ['sometimes', 'exists:positions,id'],
            'hire_date' => ['sometimes', 'date'],
            'status' => ['sometimes', 'in:active,inactive,on_leave,terminated'],
            'primary_location_id' => ['sometimes', 'nullable', 'exists:locations,id'],
            'rotation_pattern_id' => ['sometimes', 'nullable', 'exists:rotation_patterns,id'],
            'supervisor_id' => ['sometimes', 'nullable', 'exists:employees,id'],
        ];
    }
}