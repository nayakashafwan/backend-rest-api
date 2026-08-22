<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class CheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'embedding' => ['required', 'array'],
            'embedding.*' => ['numeric'],
            'model_version' => ['required', 'string', 'max:50'],
            'liveness_score' => ['required', 'numeric', 'between:0,1'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0'],
            'photo' => ['required'],
            'device_fingerprint' => ['nullable', 'array'],
            'captured_at' => ['nullable', 'date'],
        ];
    }
}