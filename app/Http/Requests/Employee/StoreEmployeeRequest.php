<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Otorisasi dicek melalui middleware can:
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'exists:users,id'],
            'nip' => ['required', 'string', 'max:50', 'unique:employees,nip'],
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:M,F'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'department_id' => ['required', 'exists:departments,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'hire_date' => ['required', 'date'],
            'status' => ['required', 'in:active,inactive,on_leave,terminated'],
            'primary_location_id' => ['nullable', 'exists:locations,id'],
            'rotation_pattern_id' => ['nullable', 'exists:rotation_patterns,id'],
            'supervisor_id' => ['nullable', 'exists:employees,id'],
        ];
    }
}