<?php


namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'unique:shifts,code'],
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'is_cross_day' => ['boolean'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0'],
            'early_leave_tolerance_minutes' => ['required', 'integer', 'min:0'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_duration_minutes' => ['nullable', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'max:20'],
            'expected_work_minutes' => ['required', 'integer', 'min:0'],
        ];
    }
}