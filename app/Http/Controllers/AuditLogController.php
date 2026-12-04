<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AuditLogController extends Controller
{
    /**
     * Menampilkan jejak audit sistem append-only khusus DPO (RF-21 & SDD 3.5.10).
     */
    public function index(Request $request): InertiaResponse
    {
        $orgId = $request->user()->organization_id;

        $query = AuditLog::with(['actor:id,name,email,role', 'incident:id,code,title'])
            ->where('organization_id', $orgId)
            ->orderBy('occurred_at', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        $logs = $query->paginate(20)->withQueryString();

        $availableActions = AuditLog::where('organization_id', $orgId)
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'availableActions' => $availableActions,
            'filters' => [
                'action' => $request->input('action', ''),
            ],
        ]);
    }
}
