<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDpo();
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:APPROVED,OVERRIDDEN'],
            'override_reason' => ['nullable', 'string', 'required_if:decision,OVERRIDDEN'],
            'final_notifiable_status' => ['nullable', 'string', 'in:NOTIFIABLE,NOT_NOTIFIABLE', 'required_if:decision,OVERRIDDEN'],
            'final_significant_harm' => ['nullable', 'boolean'],
        ];
    }
}
