<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRotationPatternRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pattern = $this->route('rotationPattern');

        return [
            'code' => ['sometimes', 'string', 'max:20', Rule::unique('rotation_patterns', 'code')->ignore($pattern)],
            'name' => ['sometimes', 'string', 'max:100'],
            'cycle_length_days' => ['sometimes', 'integer', 'min:1'],
            'reference_date' => ['sometimes', 'date'],
            'description' => ['nullable', 'string'],

            'days' => ['sometimes', 'array', 'min:1'],
            'days.*.day_index' => ['required_with:days', 'integer', 'min:0'],
            'days.*.shift_id' => ['required_with:days', 'exists:shifts,id'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (! $this->has('days')) {
                return;
            }

            $pattern = $this->route('rotationPattern');
            // Kalau cycle_length_days tidak dikirim di request ini, pakai nilai lama dari DB.
            $cycleLength = $this->input('cycle_length_days', $pattern?->cycle_length_days);
            $days = $this->input('days', []);

            foreach ($days as $i => $day) {
                if (isset($day['day_index']) && $cycleLength && $day['day_index'] >= $cycleLength) {
                    $validator->errors()->add(
                        "days.{$i}.day_index",
                        'day_index tidak boleh melebihi cycle_length_days - 1.'
                    );
                }
            }

            $indexes = array_column($days, 'day_index');
            if (count($indexes) !== count(array_unique($indexes))) {
                $validator->errors()->add('days', 'day_index tidak boleh duplikat dalam satu pattern.');
            }
        });
    }
}