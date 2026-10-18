<?php

namespace App\Models;

use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimelineEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'incident_id',
        'evidence_id',
        'event_time',
        'description',
        'source',
        'origin',
        'verification_status',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'event_time' => 'datetime',
            'origin' => TimelineOrigin::class,
            'verification_status' => TimelineVerificationStatus::class,
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(Evidence::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isVerified(): bool
    {
        return $this->verification_status === TimelineVerificationStatus::VERIFIED;
    }

    public function isAiGenerated(): bool
    {
        return $this->origin === TimelineOrigin::AI;
    }
}
