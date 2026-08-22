<?php

namespace App\Http\Requests\RequestForm;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:leave,permission,overtime,attendance_correction,shift_swap'],
            'reason' => ['required', 'string', 'max:1000'],

            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],

            'target_employee_id' => ['required_if:type,shift_swap', 'nullable', 'exists:employees,id'],
            'metadata' => ['required_if:type,attendance_correction', 'nullable', 'array'],

            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'], // 5MB
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $type = $this->input('type');

            if ($type === 'overtime' && (! $this->filled('start_time') || ! $this->filled('end_time'))) {
                $validator->errors()->add('start_time', 'Jam mulai dan selesai wajib diisi untuk pengajuan lembur.');
            }

            if ($type === 'leave' && ! $this->filled('end_date')) {
                $validator->errors()->add('end_date', 'Tanggal selesai wajib diisi untuk pengajuan cuti.');
            }
        });
    }
}