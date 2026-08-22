<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'string', 'max:20', Rule::unique('shifts', 'code')->ignore($this->route('shift'))],
            'name' => ['sometimes', 'string', 'max:100'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'is_cross_day' => ['sometimes', 'boolean'],
            'late_tolerance_minutes' => ['sometimes', 'integer', 'min:0'],
            'early_leave_tolerance_minutes' => ['sometimes', 'integer', 'min:0'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_duration_minutes' => ['nullable', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'max:20'],
            'expected_work_minutes' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}