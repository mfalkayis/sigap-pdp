<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReportDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDpo() ?? false;
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string'],
        ];
    }
}