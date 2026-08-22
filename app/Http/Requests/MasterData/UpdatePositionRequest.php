<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePositionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'department_id' => ['sometimes', 'exists:departments,id'],
            'code' => ['sometimes', 'string', 'max:20', Rule::unique('positions', 'code')->ignore($this->route('position'))],
            'name' => ['sometimes', 'string', 'max:100'],
            'level' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ];
    }
}