<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'draft_id',
        'version_no',
        'content',
        'edited_by',
        'edited_at',
    ];

    protected function casts(): array
    {
        return [
            'version_no' => 'integer',
            'edited_at' => 'datetime',
        ];
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(ReportDraft::class, 'draft_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}