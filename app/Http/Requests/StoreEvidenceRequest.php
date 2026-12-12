<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDpo() || $this->user()?->isItStaff();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:LOG,NARRATIVE'],
            'evidence_file' => [
                'nullable',
                'file',
                'max:10240',
                'extensions:log,txt,csv,json,pdf,docx,png,jpg,jpeg,webp',
                'required_if:type,LOG',
            ],
            'caption' => ['nullable', 'string', 'max:4000'],
            'narrative_content' => ['nullable', 'string', 'required_if:type,NARRATIVE'],
        ];
    }
}
