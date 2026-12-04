<?php

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreIncidentRequest;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class IncidentController extends Controller
{
    /**
     * Menampilkan dashboard utama dan daftar seluruh insiden (UC-13 & UC-16).
     */
    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();

        $scopedBase = Incident::whereNull('archived_at')
            ->where('organization_id', $user->organization_id);

        // UC-16: IT Staff hanya melihat insiden yang ditugaskan aktif kepadanya
        if ($user->isItStaff()) {
            $scopedBase->where(function ($query) use ($user) {
                $query->whereHas('activeAssignments', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhere(function ($fallback) use ($user) {
                        $fallback->where('created_by', $user->id)
                            ->whereDoesntHave('assignments', fn ($q) => $q->where('user_id', $user->id));
                    });
            });
        }

        // Statistik Kepatuhan PDP (Stat Cards)
        $stats = [
            'total' => (clone $scopedBase)->count(),
            'notifiable' => (clone $scopedBase)->where('status', IncidentStatus::NOTIFIABLE)->count(),
            'under_assessment' => (clone $scopedBase)->where('status', IncidentStatus::UNDER_ASSESSMENT)->count(),
            'awaiting_decision' => (clone $scopedBase)->where('status', IncidentStatus::AWAITING_MANUAL_DECISION)->count(),
            'completed' => (clone $scopedBase)->where('status', IncidentStatus::COMPLETED)->count(),
        ];

        // Daftar Insiden Terkini
        $incidents = (clone $scopedBase)
            ->with(['creator', 'confirmer'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // UC-19: Banner peringatan tenggat 72 jam pada dashboard untuk DPO
        $urgentIncidents = $user->isDpo()
            ? Incident::where('organization_id', $user->organization_id)
                ->where('status', IncidentStatus::NOTIFIABLE)
                ->whereNotNull('deadline_at')
                ->whereNull('completed_at')
                ->whereNull('archived_at')
                ->where('deadline_at', '<=', now()->addHours(48))
                ->orderBy('deadline_at', 'asc')
                ->get(['id', 'code', 'title', 'deadline_at'])
                ->map(fn (Incident $inc) => [
                    'id' => $inc->id,
                    'code' => $inc->code,
                    'title' => $inc->title,
                    'remaining_hours' => $inc->remainingHours(),
                    'is_overdue' => $inc->isDeadlineOverdue(),
                ])
            : [];

        return Inertia::render('Incidents/Index', compact('stats', 'incidents', 'urgentIncidents'));
    }

    /**
     * Menampilkan formulir pelaporan insiden baru (UC-03).
     */
    public function create(): InertiaResponse
    {
        $nextCode = Incident::generateNextCode();
        return Inertia::render('Incidents/Create', compact('nextCode'));
    }

    /**
     * Menyimpan data insiden baru ke database (UC-03).
     */
    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $status = match ($validated['involves_personal_data']) {
            'NO' => IncidentStatus::LOGGED_NO_PERSONAL_DATA,
            default => IncidentStatus::UNDER_ASSESSMENT,
        };

        // RF-34: Penegakan kuota insiden aktif
        if ($status !== IncidentStatus::LOGGED_NO_PERSONAL_DATA) {
            $subService = app(\App\Services\SubscriptionService::class);
            if (! $subService->canCreateActiveIncident($request->user())) {
                $usage = $subService->usageSummary($request->user());
                \App\Services\AuditLogger::record(
                    action: 'quota_blocked',
                    entityType: 'Incident',
                    detail: ['quota' => 'active_incidents', 'current' => $usage['active_incidents'], 'max' => $usage['max_active_incidents']]
                );

                $msg = $request->user()->isDpo()
                    ? "Active incident quota reached ({$usage['active_incidents']}/{$usage['max_active_incidents']} on {$usage['plan_label']}). Upgrade to Premium to open more active investigations."
                    : 'Active incident quota reached. Ask your DPO to upgrade the plan.';

                return redirect()->route('incidents.index')->with('error', $msg);
            }
        }

        $incident = Incident::create([
            'organization_id' => $request->user()->organization_id,
            'code' => Incident::generateNextCode(),
            'title' => $validated['title'],
            'discovered_at' => $validated['discovered_at'],
            'affected_system' => $validated['affected_system'],
            'description' => $validated['description'],
            'involves_personal_data' => $validated['involves_personal_data'],
            'estimated_affected' => $validated['estimated_affected'] ?? null,
            'status' => $status,
            'created_by' => $request->user()->id,
        ]);

        // Otomatis tugaskan IT Staff pelapor ke insiden yang dibuatnya (UC-03 & UC-16)
        if ($request->user()->isItStaff()) {
            IncidentAssignment::create([
                'incident_id' => $incident->id,
                'user_id' => $request->user()->id,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]);
        }

        \App\Services\AuditLogger::record(
            action: 'incident_created',
            entityType: 'Incident',
            entityId: $incident->id,
            incidentId: $incident->id,
            detail: ['code' => $incident->code, 'status' => $incident->status->value]
        );

        return redirect()->route('incidents.index')->with('success', "New breach incident {$incident->code} has been successfully reported.");
    }

    /**
     * Menampilkan detail lengkap insiden, linimasa kronologi, berkas bukti, dan riwayat asesmen (UC-04, UC-05, UC-06, UC-14, UC-16).
     */
    public function show(Request $request, int $id): InertiaResponse
    {
        $incident = Incident::with([
            'creator',
            'confirmer',
            'activeAssignments.assignee',
            'activeAssignments.assigner',
            'evidences.uploader',
            'timelineEntries.updater',
            'timelineEntries.evidence',
            'latestAssessment.decidedBy',
            'assessments.decidedBy',
            'reportDrafts.versions.editor',
            'reportDrafts.creator',
            'reportDrafts.finalizer',
            'reportSubmissions.recorder',
        ])->findOrFail($id);

        if (! $incident->isAccessibleBy($request->user())) {
            abort(403, 'You are not assigned to this incident.');
        }

        $dataCategories = \App\Services\AssessmentService::DATA_CATEGORIES;

        $availableItStaff = $request->user()->isDpo()
            ? User::where('organization_id', $request->user()->organization_id)
                ->where('role', UserRole::IT_STAFF)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
            : [];

        // UC-14: Siapkan HTML Ringkasan Eksekutif yang sudah FINAL untuk role Management
        $finalExecutiveDraft = $incident->reportDrafts
            ->first(fn ($d) => $d->type === ReportType::EXECUTIVE && $d->status === ReportStatus::FINAL);

        $executiveSummaryHtml = $finalExecutiveDraft
            ? Str::markdown($finalExecutiveDraft->content)
            : null;

        return Inertia::render('Incidents/Show', compact(
            'incident',
            'dataCategories',
            'availableItStaff',
            'executiveSummaryHtml'
        ));
    }

    /**
     * Menugaskan IT Staff aktif pada insiden tertentu (UC-16).
     */
    public function assignStaff(Request $request, int $id): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
        abort_unless($incident->isAccessibleBy($request->user()), 403);

        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('organization_id', $request->user()->organization_id)
                    ->where('role', UserRole::IT_STAFF->value)
                    ->where('is_active', true),
            ],
        ], [
            'user_id.exists' => 'Selected user must be an active IT Staff account.',
        ]);

        $alreadyAssigned = $incident->activeAssignments()
            ->where('user_id', $validated['user_id'])
            ->exists();

        if ($alreadyAssigned) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'This IT Staff member is already assigned to this incident.');
        }

        $assignment = IncidentAssignment::create([
            'incident_id' => $incident->id,
            'user_id' => $validated['user_id'],
            'assigned_by' => $request->user()->id,
            'assigned_at' => now(),
        ]);

        \App\Services\AuditLogger::record(
            action: 'staff_assigned',
            entityType: 'IncidentAssignment',
            entityId: $assignment->id,
            incidentId: $incident->id,
            detail: ['user_id' => (int) $validated['user_id']]
        );

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'IT Staff member has been assigned to this incident.');
    }

    /**
     * Mencabut penugasan IT Staff pada insiden (UC-16).
     */
    public function revokeStaff(Request $request, int $id, int $assignmentId): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $assignment = IncidentAssignment::where('incident_id', $incident->id)
            ->whereNull('revoked_at')
            ->findOrFail($assignmentId);

        $assignment->update([
            'revoked_at' => now(),
        ]);

        \App\Services\AuditLogger::record(
            action: 'staff_revoked',
            entityType: 'IncidentAssignment',
            entityId: $assignment->id,
            incidentId: $incident->id,
            detail: ['user_id' => $assignment->user_id]
        );

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'IT Staff assignment has been revoked immediately.');
    }

        /**
     * Memverifikasi entri linimasa oleh DPO (UC-18).
     */
    public function verifyTimeline(Request $request, int $id, int $timelineId): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $entry = TimelineEntry::where('incident_id', $incident->id)->findOrFail($timelineId);

        $entry->update([
            'verification_status' => TimelineVerificationStatus::VERIFIED,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Timeline milestone has been officially verified by DPO.');
    }

    /**
     * Menolak entri linimasa temuan AI oleh DPO (UC-18).
     */
    public function rejectTimeline(Request $request, int $id, int $timelineId): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $entry = TimelineEntry::where('incident_id', $incident->id)->findOrFail($timelineId);

        $entry->update([
            'verification_status' => TimelineVerificationStatus::REJECTED,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Timeline entry has been marked as rejected by DPO.');
    }

    /**
     * Mengubah detail insiden (sistem terdampak, deskripsi, estimasi, dan penanda PII oleh DPO - UC-17).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
        $user = $request->user();

        if (! $incident->isAccessibleBy($user)) {
            abort(403, 'You are not assigned to this incident.');
        }

        if (in_array($incident->status, [IncidentStatus::COMPLETED, IncidentStatus::NOT_NOTIFIABLE], true)) {
            abort(403, 'Incident is closed or marked Not Notifiable and is read-only.');
        }

        $rules = [
            'affected_system' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'estimated_affected' => ['nullable', 'integer', 'min:0'],
        ];

        if ($user->isDpo()) {
            $rules['involves_personal_data'] = ['nullable', Rule::in(['YES', 'NO', 'UNSURE'])];
        }

        $validated = $request->validate($rules, [
            'estimated_affected.integer' => 'Enter a whole number of 0 or more.',
            'estimated_affected.min' => 'Enter a whole number of 0 or more.',
        ]);

        $newPii = ($user->isDpo() && ! empty($validated['involves_personal_data']))
            ? $validated['involves_personal_data']
            : $incident->involves_personal_data->value;

        // SRS Bab 2.6 Poin 1: Mengubah penanda data pribadi dari NO ke YES/UNSURE dihitung sebagai insiden aktif baru
        if (
            $incident->status === IncidentStatus::LOGGED_NO_PERSONAL_DATA
            && $newPii !== 'NO'
            && ! app(\App\Services\SubscriptionService::class)->canCreateActiveIncident($user)
        ) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'Active incident quota reached. Upgrade to Premium to convert this log into an active PII investigation.');
        }

        $oldValues = [
            'affected_system' => $incident->affected_system,
            'description' => $incident->description,
            'estimated_affected' => $incident->estimated_affected,
            'involves_personal_data' => $incident->involves_personal_data->value,
        ];

        $updatePayload = [
            'affected_system' => $validated['affected_system'],
            'description' => $validated['description'],
            'estimated_affected' => $validated['estimated_affected'] ?? null,
            'involves_personal_data' => $newPii,
        ];

        if ($incident->status === IncidentStatus::LOGGED_NO_PERSONAL_DATA && $newPii !== 'NO') {
            $updatePayload['status'] = IncidentStatus::UNDER_ASSESSMENT;
        }

        $incident->update($updatePayload);

        \App\Services\AuditLogger::record(
            action: 'incident_updated',
            entityType: 'Incident',
            entityId: $incident->id,
            incidentId: $incident->id,
            detail: ['old' => $oldValues, 'new' => $updatePayload]
        );

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Incident details have been updated.');
    }

    /**
     * Menambahkan entri linimasa secara manual oleh DPO atau IT Staff yang ditugaskan (UC-18).
     */
    public function storeTimeline(Request $request, int $id): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
        $user = $request->user();

        if (! $incident->isAccessibleBy($user)) {
            abort(403, 'You are not assigned to this incident.');
        }

        if (in_array($incident->status, [IncidentStatus::COMPLETED, IncidentStatus::NOT_NOTIFIABLE], true)) {
            abort(403, 'Timeline is read-only for closed incidents.');
        }

        $validated = $request->validate([
            'event_time' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            'source' => ['nullable', 'string', 'max:200'],
        ]);

        $entry = TimelineEntry::create([
            'incident_id' => $incident->id,
            'event_time' => $validated['event_time'],
            'description' => $validated['description'],
            'source' => $validated['source'] ?: 'Manual Investigation Note',
            'origin' => TimelineOrigin::MANUAL,
            'verification_status' => TimelineVerificationStatus::VERIFIED,
            'updated_by' => $user->id,
        ]);

        \App\Services\AuditLogger::record(
            action: 'timeline_entry_added',
            entityType: 'TimelineEntry',
            entityId: $entry->id,
            incidentId: $incident->id,
            detail: ['event_time' => $entry->event_time?->toISOString(), 'description' => $entry->description]
        );

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Manual timeline entry has been added.');
    }

    /**
     * Mengubah entri linimasa yang sudah ada & mengurutkan ulang menurut waktu kejadian (UC-18).
     */
    public function updateTimeline(Request $request, int $id, int $timelineId): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
        $user = $request->user();

        if (! $incident->isAccessibleBy($user)) {
            abort(403, 'You are not assigned to this incident.');
        }

        if (in_array($incident->status, [IncidentStatus::COMPLETED, IncidentStatus::NOT_NOTIFIABLE], true)) {
            abort(403, 'Timeline is read-only for closed incidents.');
        }

        $entry = TimelineEntry::where('incident_id', $incident->id)->findOrFail($timelineId);

        $validated = $request->validate([
            'event_time' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            'source' => ['nullable', 'string', 'max:200'],
        ]);

        $oldValues = [
            'event_time' => $entry->event_time?->toISOString(),
            'description' => $entry->description,
            'source' => $entry->source,
        ];

        $entry->update([
            'event_time' => $validated['event_time'],
            'description' => $validated['description'],
            'source' => $validated['source'] ?: $entry->source,
            'verification_status' => $user->isDpo() ? TimelineVerificationStatus::VERIFIED : $entry->verification_status,
            'updated_by' => $user->id,
        ]);

        \App\Services\AuditLogger::record(
            action: 'timeline_entry_updated',
            entityType: 'TimelineEntry',
            entityId: $entry->id,
            incidentId: $incident->id,
            detail: ['old' => $oldValues, 'new' => $validated]
        );

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Timeline entry has been updated.');
    }
}


