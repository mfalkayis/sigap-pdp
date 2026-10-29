<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDpo() ?? false;
    }

    public function rules(): array
    {
        return [
            'submitted_at' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
        ];
    }
}