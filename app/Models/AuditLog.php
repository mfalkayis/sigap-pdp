<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'occurred_at',
        'actor_id',
        'action',
        'entity_type',
        'entity_id',
        'incident_id',
        'detail',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'detail' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Audit logs are immutable and append-only.');
        });

        static::deleting(function () {
            throw new LogicException('Audit logs are immutable and append-only.');
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
