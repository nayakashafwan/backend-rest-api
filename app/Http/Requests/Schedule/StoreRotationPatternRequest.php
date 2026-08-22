<?php


namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class StoreRotationPatternRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'unique:rotation_patterns,code'],
            'name' => ['required', 'string', 'max:100'],
            'cycle_length_days' => ['required', 'integer', 'min:1'],
            'reference_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],

            'days' => ['required', 'array', 'min:1'],
            'days.*.day_index' => ['required', 'integer', 'min:0'],
            'days.*.shift_id' => ['required', 'exists:shifts,id'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $cycleLength = $this->input('cycle_length_days');
            $days = $this->input('days', []);

            // day_index tidak boleh melebihi cycle_length_days - 1
            foreach ($days as $i => $day) {
                if (isset($day['day_index']) && $cycleLength && $day['day_index'] >= $cycleLength) {
                    $validator->errors()->add(
                        "days.{$i}.day_index",
                        'day_index tidak boleh melebihi cycle_length_days - 1.'
                    );
                }
            }

            // day_index tidak boleh duplikat dalam satu pattern
            $indexes = array_column($days, 'day_index');
            if (count($indexes) !== count(array_unique($indexes))) {
                $validator->errors()->add('days', 'day_index tidak boleh duplikat dalam satu pattern.');
            }
        });
    }
}