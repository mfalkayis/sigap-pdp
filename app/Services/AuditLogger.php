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
        ?int $actorId = null,
        ?int $organizationId = null
    ): AuditLog {
        $resolvedActorId = $actorId ?? auth()->id();
        $resolvedOrgId = $organizationId
            ?? auth()->user()?->organization_id
            ?? ($resolvedActorId ? \App\Models\User::where('id', $resolvedActorId)->value('organization_id') : null)
            ?? ($incidentId ? \App\Models\Incident::where('id', $incidentId)->value('organization_id') : null);

        return AuditLog::create([
            'organization_id' => $resolvedOrgId,
            'occurred_at' => now()->utc(),
            'actor_id' => $resolvedActorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'incident_id' => $incidentId,
            'detail' => $detail,
        ]);
    }
}
