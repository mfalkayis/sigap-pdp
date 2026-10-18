<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmAffectedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDpo();
    }

    public function rules(): array
    {
        return [
            'confirmed_affected' => ['required', 'integer', 'min:0'],
            'involves_personal_data' => ['nullable', 'string', 'in:YES,NO,UNSURE'],
        ];
    }
}
