<?php

namespace App\Http\Requests\RequestForm;

use Illuminate\Foundation\Http\FormRequest;

class ApprovalActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Reject wajib disertai alasan; approve boleh tanpa komentar.
        $requiresComment = $this->routeIs('requests.reject');

        return [
            'comment' => [$requiresComment ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }
}