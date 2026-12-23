<?php

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Enums\ReportGeneratorType;
use App\Enums\ReportType;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Http\Requests\GenerateReportRequest;
use App\Http\Requests\RecordSubmissionRequest;
use App\Http\Requests\UpdateReportDraftRequest;
use App\Models\Incident;
use App\Models\ReportDraft;
use App\Models\ReportSubmission;
use App\Models\TimelineEntry;
use App\Services\ReportGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(
        protected ReportGenerationService $reportService
    ) {}

    /**
     * Membuat atau regenerasi draf laporan hukum (UC-07, UC-08, UC-09).
     */
    public function generate(GenerateReportRequest $request, int $incidentId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);

        try {
            $type = ReportType::from($request->validated('type'));
            $generatorType = $request->validated('generator_type')
                ? ReportGeneratorType::from($request->validated('generator_type'))
                : ReportGeneratorType::TEMPLATE;

            // RF-34: Penguncian Draf AI Individual & Executive Summary pada Paket Free
            if (
                $generatorType === ReportGeneratorType::AI
                && in_array($type, [ReportType::INDIVIDUAL, ReportType::EXECUTIVE], true)
                && ! app(\App\Services\SubscriptionService::class)->currentSubscription($request->user())->isPremiumActive()
            ) {
                \App\Services\AuditLogger::record(
                    action: 'quota_blocked',
                    entityType: 'ReportDraft',
                    incidentId: $incident->id,
                    detail: ['feature' => $type->value . '_AI', 'plan' => 'FREE']
                );

                return redirect()->route('incidents.show', $incident->id)
                    ->with('error', 'AI drafting for Individual Notification and Executive Summary requires an active Premium Plan.');
            }

            $draft = $this->reportService->generate($incident, $type, $request->user(), $generatorType);

            return redirect()->route('incidents.show', $incident->id)
                ->with('success', "{$type->label()} draft has been successfully generated (Version #{$draft->latestVersion->version_no}).");
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Memperbarui isi draf laporan dan mencatat nomor versi revisi baru (UC-10 & UC-12).
     */
    public function update(UpdateReportDraftRequest $request, int $incidentId, int $draftId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $draft = ReportDraft::where('incident_id', $incident->id)->findOrFail($draftId);

        $this->reportService->updateDraft($draft, $request->validated('content'), $request->user());

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', "Report draft has been updated and recorded as Revision #{$draft->latestVersion->version_no}.");
    }

    /**
     * Memfinalisasi dan mengunci draf laporan (UC-20).
     */
    public function finalize(Request $request, int $incidentId, int $draftId): RedirectResponse
    {
        if (! $request->user()?->isDpo()) {
            abort(403, 'Only Data Protection Officers (DPO) are authorized to finalize reports.');
        }

        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $draft = ReportDraft::where('incident_id', $incident->id)->findOrFail($draftId);

        try {
            $this->reportService->finalizeDraft($draft, $request->user());

            \App\Services\AuditLogger::record(
                action: 'report_finalized',
                entityType: 'ReportDraft',
                entityId: $draft->id,
                incidentId: $incident->id,
                detail: ['type' => $draft->type->value, 'status' => 'FINAL']
            );

            return redirect()->route('incidents.show', $incident->id)
                ->with('success', "Report {$draft->type->label()} has been finalized and locked.");
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Mengunduh berkas laporan resmi (UC-11).
     */
    public function export(Request $request, int $incidentId, int $draftId): Response
    {
        if (! $request->user()?->isDpo()) {
            abort(403, 'Unauthorized.');
        }

        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $draft = ReportDraft::where('incident_id', $incident->id)->findOrFail($draftId);

        $filename = "{$incident->code}-{$draft->type->value}-REPORT.md";

        return response($draft->content, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
     /**
     * Menampilkan dokumen laporan cetak resmi berstandar UU PDP / Print-Ready PDF (UC-11).
     */
    public function printView(Request $request, int $incidentId, int $draftId): InertiaResponse
    {
        if (! $request->user()?->isDpo()) {
            abort(403, 'Unauthorized.');
        }

        $incident = Incident::with(['creator', 'latestAssessment', 'timelineEntries', 'evidences'])
            ->findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);

        $draft = ReportDraft::where('incident_id', $incident->id)->findOrFail($draftId);

        // Konversi markdown laporan menjadi semantic HTML secara aman (strip raw HTML & unsafe links)
        $htmlContent = \Illuminate\Support\Str::markdown($draft->content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
        $org = $request->user()->organization;

        return Inertia::render('Reports/Print', [
            'incident' => $incident,
            'draft' => $draft,
            'htmlContent' => $htmlContent,
            'dpo' => $request->user(),
            'organization' => $org ? [
                'id' => $org->id,
                'name' => $org->name,
                'address' => $org->address,
                'phone' => $org->phone,
                'website' => $org->website,
                'dpo_title' => $org->dpo_title ?: 'Data Protection Officer',
                'logo_url' => $org->logo_path ? route('organization.logo', $org->id) . '?v=' . $org->updated_at?->timestamp : null,
            ] : null,
            'printedAt' => now()->format('d F Y, H:i T'),
            'appVersion' => config('app.version', '1.1.0'),
        ]);
    }

    /**
     * Mencatat bukti penyerahan laporan eksternal ke regulator & menutup insiden (UC-21).
     */
    public function recordSubmission(RecordSubmissionRequest $request, int $incidentId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);
        abort_unless($incident->isAccessibleBy($request->user()), 403);
        $validated = $request->validated();

        DB::transaction(function () use ($incident, $validated, $request) {
            ReportSubmission::create([
                'incident_id' => $incident->id,
                'submitted_at' => $validated['submitted_at'],
                'reference_no' => $validated['reference_no'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            $refText = $validated['reference_no'] ? " (Ref: {$validated['reference_no']})" : '';

            $incident->update([
                'status' => IncidentStatus::COMPLETED,
                'completed_at' => now(),
            ]);

            \App\Services\AuditLogger::record(
                action: 'incident_closed',
                entityType: 'Incident',
                entityId: $incident->id,
                incidentId: $incident->id,
                detail: ['reference_no' => $validated['reference_no'] ?? null, 'status' => 'COMPLETED']
            );

            TimelineEntry::create([
                'incident_id' => $incident->id,
                'event_time' => $validated['submitted_at'],
                'description' => "Official regulatory report submission recorded by DPO{$refText}. Incident successfully closed.",
                'source' => 'Regulatory Submission Sign-off',
                'origin' => TimelineOrigin::MANUAL,
                'verification_status' => TimelineVerificationStatus::VERIFIED,
                'updated_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', "Report submission recorded and Incident {$incident->code} has been closed as Completed.");
    }
}