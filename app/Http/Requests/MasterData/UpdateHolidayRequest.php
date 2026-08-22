<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHolidayRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'date', Rule::unique('holidays', 'date')->ignore($this->route('holiday'))],
            'name' => ['sometimes', 'string', 'max:150'],
            'type' => ['sometimes', 'in:national,regional,company'],
            'is_recurring' => ['boolean'],
            'description' => ['nullable', 'string'],
        ];
    }
}