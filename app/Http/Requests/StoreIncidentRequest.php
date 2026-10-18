<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDpo() || $this->user()?->isItStaff();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'discovered_at' => ['required', 'date'],
            'affected_system' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'involves_personal_data' => ['required', 'string', 'in:YES,NO,UNSURE'],
            'estimated_affected' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
