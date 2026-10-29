<?php

namespace App\Models;

use App\Enums\ReportGeneratorType;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReportDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'incident_id',
        'type',
        'content',
        'status',
        'generated_by',
        'finalized_by',
        'finalized_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'status' => ReportStatus::class,
            'generated_by' => ReportGeneratorType::class,
            'finalized_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /**
     * Riwayat versi perubahan draf (audit trail revisi DPO).
     */
    public function versions(): HasMany
    {
        return $this->hasMany(DraftVersion::class, 'draft_id')->orderBy('version_no', 'desc');
    }

    /**
     * Versi revisi terbaru.
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(DraftVersion::class, 'draft_id')->latestOfMany('version_no');
    }

    public function isFinal(): bool
    {
        return $this->status === ReportStatus::FINAL;
    }

    public function isDraft(): bool
    {
        return $this->status === ReportStatus::DRAFT;
    }
}