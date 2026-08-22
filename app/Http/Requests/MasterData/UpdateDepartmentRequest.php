<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($this->route('department'))],
            'name' => ['sometimes', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:departments,id'],
        ];
    }
}