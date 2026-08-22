<?php

namespace App\Http\Requests\Face;

use Illuminate\Foundation\Http\FormRequest;

class FaceEnrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'model_version' => ['required', 'string', 'max:50'],
            'dimensions' => ['required', 'integer', 'min:1'],
            'samples' => ['required', 'array', 'min:3', 'max:5'],
            'samples.*.embedding' => ['required', 'array'],
            'samples.*.embedding.*' => ['numeric'],
            'samples.*.quality_score' => ['required', 'numeric', 'between:0,1'],
        ];
    }
}