<?php

namespace App\Http\Requests;

use App\Enums\ReportGeneratorType;
use App\Enums\ReportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDpo() ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::enum(ReportType::class)],
            'generator_type' => ['nullable', 'string', Rule::enum(ReportGeneratorType::class)],
        ];
    }
}