<?php

namespace App\Http\Controllers;

use App\Enums\AssessmentDecision;
use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Http\Requests\ConfirmAffectedRequest;
use App\Http\Requests\DecideAssessmentRequest;
use App\Models\Assessment;
use App\Models\Incident;
use App\Models\TimelineEntry;
use App\Services\AssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssessmentController extends Controller
{
    public function __construct(
        protected AssessmentService $assessmentService
    ) {}

    /**
     * Menetapkan jumlah resmi individu terdampak dan penanda data pribadi oleh DPO (UC-17 & Aturan 2.7.1).
     */
    public function confirmAffected(ConfirmAffectedRequest $request, int $incidentId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);

        $validated = $request->validated();

        $involvement = $validated['involves_personal_data'] ?? (
            $validated['confirmed_affected'] > 0
                ? PersonalDataInvolvement::YES->value
                : $incident->involves_personal_data->value
        );

        $oldConfirmed = $incident->confirmed_affected;

        $incident->update([
            'confirmed_affected' => $validated['confirmed_affected'],
            'involves_personal_data' => $involvement,
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
        ]);

        \App\Services\AuditLogger::record(
            action: 'confirmed_affected_updated',
            entityType: 'Incident',
            entityId: $incident->id,
            incidentId: $incident->id,
            detail: ['old' => $oldConfirmed, 'new' => (int) $validated['confirmed_affected']]
        );

        TimelineEntry::create([
            'incident_id' => $incident->id,
            'event_time' => now(),
            'description' => "DPO confirmed {$validated['confirmed_affected']} individuals affected by the breach.",
            'source' => 'DPO Investigation Confirmation',
            'origin' => TimelineOrigin::MANUAL,
            'verification_status' => TimelineVerificationStatus::VERIFIED,
            'updated_by' => $request->user()->id,
        ]);

        $wasDecided = in_array($incident->status, [IncidentStatus::NOTIFIABLE, IncidentStatus::NOT_NOTIFIABLE], true);
        $successMsg = $wasDecided
            ? 'Confirmed affected individuals count recorded. Assessment may need to be re-run.'
            : 'Confirmed affected individuals count has been successfully recorded.';

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', $successMsg);
    }

    /**
     * Menjalankan evaluasi notifiability dan skor bahaya signifikan (UC-06).
     */
    public function runAssessment(Request $request, int $incidentId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);

        if (is_null($incident->confirmed_affected)) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'Assessment cannot proceed before DPO confirms the number of affected individuals (SRS 2.7.1).');
        }

        $validated = $request->validate([
            'data_categories' => ['nullable', 'array'],
            'data_categories.*' => ['string'],
        ]);

        $assessment = $this->assessmentService->evaluate(
            $incident,
            $validated['data_categories'] ?? []
        );

        // Status insiden bertransisi ke AWAITING_MANUAL_DECISION untuk ditinjau DPO (SRS 2.7.3)
        $incidentData = [
            'status' => IncidentStatus::AWAITING_MANUAL_DECISION,
        ];
        if (! empty($validated['data_categories']) || ($incident->confirmed_affected ?? 0) > 0) {
            $incidentData['involves_personal_data'] = PersonalDataInvolvement::YES;
        }
        $incident->update($incidentData);

        $recLabel = $assessment->notifiable_status === 'NOTIFIABLE' ? 'Notifiable' : 'Not Notifiable';

        TimelineEntry::create([
            'incident_id' => $incident->id,
            'event_time' => now(),
            'description' => "Compliance assessment executed. Score: {$assessment->harm_score} ({$assessment->harm_category->label()}). System Recommendation: {$recLabel}.",
            'source' => 'Automated Assessment Engine',
            'origin' => TimelineOrigin::MANUAL,
            'verification_status' => TimelineVerificationStatus::VERIFIED,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Assessment completed. Risk harm score and recommendation ready for DPO decision.');
    }

    /**
     * Persetujuan resmi atau override atas rekomendasi asesmen oleh DPO (UC-07).
     * Memicu aktivasi tenggat waktu 72 jam jika berstatus NOTIFIABLE.
     */
    public function decide(DecideAssessmentRequest $request, int $incidentId, int $assessmentId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $assessment = Assessment::where('incident_id', $incident->id)->findOrFail($assessmentId);

        $validated = $request->validated();

        $isOverridden = $validated['decision'] === 'OVERRIDDEN';

        $finalNotifiableStatus = $isOverridden
            ? $validated['final_notifiable_status']
            : $assessment->notifiable_status;

        $finalSignificantHarm = $isOverridden
            ? (bool) ($request->input('final_significant_harm') ?? false)
            : (bool) $assessment->recommended_significant_harm;

        DB::transaction(function () use ($assessment, $incident, $validated, $isOverridden, $finalNotifiableStatus, $finalSignificantHarm, $request) {
            $assessment->update([
                'decision' => $validated['decision'],
                'override_reason' => $isOverridden ? $validated['override_reason'] : null,
                'final_significant_harm' => $finalSignificantHarm,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
            ]);

            // Transisi status insiden dan aktivasi tenggat waktu 72 jam (UU PDP & SRS 2.7.3)
            if ($finalNotifiableStatus === 'NOTIFIABLE') {
                $incident->status = IncidentStatus::NOTIFIABLE;
                $incident->deadline_at = now()->addHours(72); // Pemicu resmi tenggat 72 jam!
            } else {
                $incident->status = IncidentStatus::NOT_NOTIFIABLE;
                $incident->deadline_at = null;
            }
            $incident->save();

            $statusLabel = $finalNotifiableStatus === 'NOTIFIABLE' ? 'Notifiable' : 'Not Notifiable';
            $actionNote = $isOverridden
                ? "Decision overridden to {$statusLabel}. Reason: {$assessment->override_reason}"
                : "System recommendation approved as {$statusLabel}.";

            TimelineEntry::create([
                'incident_id' => $incident->id,
                'event_time' => now(),
                'description' => "DPO finalized compliance status: {$statusLabel}. {$actionNote}",
                'source' => 'DPO Final Regulatory Decision',
                'origin' => TimelineOrigin::MANUAL,
                'verification_status' => TimelineVerificationStatus::VERIFIED,
                'updated_by' => $request->user()->id,
            ]);

            \App\Services\AuditLogger::record(
                action: $isOverridden ? 'ai_overridden' : 'assessment_decided',
                entityType: 'Assessment',
                entityId: $assessment->id,
                incidentId: $incident->id,
                detail: [
                    'decision' => $validated['decision'],
                    'final_notifiable_status' => $finalNotifiableStatus,
                    'override_reason' => $assessment->override_reason,
                ]
            );
        });

        $statusMsg = $finalNotifiableStatus === 'NOTIFIABLE'
            ? 'Mandatory 72-hour notification deadline has been activated.'
            : 'Incident logged as internal containment (not notifiable to regulator).';

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', "Compliance decision finalized successfully. {$statusMsg}");
    }
}
