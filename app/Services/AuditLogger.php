<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogger
{
    /**
     * Mencatat kejadian audit secara append-only ke tabel audit_logs (RF-21 & SDD 3.5.10).
     */
    public static function record(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?int $incidentId = null,
        array $detail = [],
        ?int $actorId = null
    ): AuditLog {
        return AuditLog::create([
            'occurred_at' => now()->utc(),
            'actor_id' => $actorId ?? auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'incident_id' => $incidentId,
            'detail' => $detail,
        ]);
    }
}
