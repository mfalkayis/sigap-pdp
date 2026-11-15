<?php

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Http\Requests\StoreIncidentRequest;
use App\Enums\TimelineVerificationStatus;
use App\Models\TimelineEntry;
use App\Models\Incident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class IncidentController extends Controller
{
    /**
     * Menampilkan dashboard utama dan daftar seluruh insiden (UC-13).
     */
    public function index(Request $request): InertiaResponse
    {
        // Statistik Kepatuhan PDP (Stat Cards)
        $stats = [
            'total' => Incident::whereNull('archived_at')->count(),
            'notifiable' => Incident::where('status', IncidentStatus::NOTIFIABLE)->whereNull('archived_at')->count(),
            'under_assessment' => Incident::where('status', IncidentStatus::UNDER_ASSESSMENT)->whereNull('archived_at')->count(),
            'awaiting_decision' => Incident::where('status', IncidentStatus::AWAITING_MANUAL_DECISION)->whereNull('archived_at')->count(),
            'completed' => Incident::where('status', IncidentStatus::COMPLETED)->whereNull('archived_at')->count(),
        ];

        // Daftar Insiden Terkini
        $incidents = Incident::with(['creator', 'confirmer'])
            ->whereNull('archived_at')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return Inertia::render('Incidents/Index', compact('stats', 'incidents'));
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

        $incident = Incident::create([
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

        return redirect()->route('incidents.index')->with('success', "New breach incident {$incident->code} has been successfully reported.");
    }

    /**
     * Menampilkan detail lengkap insiden, linimasa kronologi, berkas bukti, dan riwayat asesmen (UC-04, UC-05, UC-06).
     */
    public function show(int $id): InertiaResponse
    {
        $incident = Incident::with([
            'creator',
            'confirmer',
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

        $dataCategories = \App\Services\AssessmentService::DATA_CATEGORIES;

        return Inertia::render('Incidents/Show', compact('incident', 'dataCategories'));
    }

        /**
     * Memverifikasi entri linimasa oleh DPO (UC-18).
     */
    public function verifyTimeline(Request $request, int $id, int $timelineId): RedirectResponse
    {
        $incident = Incident::findOrFail($id);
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
        $entry = TimelineEntry::where('incident_id', $incident->id)->findOrFail($timelineId);

        $entry->update([
            'verification_status' => TimelineVerificationStatus::REJECTED,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Timeline entry has been marked as rejected by DPO.');
    }
}


