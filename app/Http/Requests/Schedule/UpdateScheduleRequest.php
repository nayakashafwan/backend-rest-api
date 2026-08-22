<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shift_id' => ['sometimes', 'exists:shifts,id'],
            'location_id' => ['sometimes', 'exists:locations,id'],
            'is_holiday' => ['sometimes', 'boolean'],
            'override_reason' => ['required', 'string', 'max:255'],
        ];
    }
}