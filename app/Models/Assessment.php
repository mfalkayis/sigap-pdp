<?php

namespace App\Models;

use App\Enums\AssessmentDecision;
use App\Enums\AssessmentMethod;
use App\Enums\HarmCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'incident_id',
        'individuals_affected',
        'method',
        'harm_score',
        'harm_category',
        'ai_reasoning',
        'data_considered',
        'notifiable_status',
        'recommended_significant_harm',
        'final_significant_harm',
        'decision',
        'override_reason',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'method' => AssessmentMethod::class,
            'harm_score' => 'float',
            'harm_category' => HarmCategory::class,
            'data_considered' => 'array',
            'recommended_significant_harm' => 'boolean',
            'final_significant_harm' => 'boolean',
            'decision' => AssessmentDecision::class,
            'decided_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isDecided(): bool
    {
        return ! is_null($this->decided_at);
    }

    public function isOverridden(): bool
    {
        return $this->decision === AssessmentDecision::OVERRIDDEN;
    }

    public function isApproved(): bool
    {
        return $this->decision === AssessmentDecision::APPROVED;
    }

    public function isNotifiable(): bool
    {
        return $this->notifiable_status === 'NOTIFIABLE';
    }
}
