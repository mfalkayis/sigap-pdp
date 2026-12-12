<?php

namespace App\Http\Controllers;

use App\Contracts\AiServiceInterface;
use App\Enums\EvidenceType;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Http\Requests\StoreEvidenceRequest;
use App\Models\Evidence;
use App\Models\Incident;
use App\Models\TimelineEntry;
use App\Services\DataMaskingService;
use App\Services\DocumentTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EvidenceController extends Controller
{
    public function __construct(
        protected DataMaskingService $dataMaskingService,
        protected AiServiceInterface $aiService,
        protected DocumentTextExtractor $documentTextExtractor
    ) {}

    /**
     * Menyimpan berkas bukti atau catatan narasi ke dalam insiden (UC-04 & UC-05).
     */
    public function store(StoreEvidenceRequest $request, int $incidentId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);

        if (! $incident->isAccessibleBy($request->user())) {
            abort(403, 'You are not assigned to this incident.');
        }
        $validated = $request->validated();

        $fileName = null;
        $filePath = null;
        $content = null;
        $sizeBytes = 0;

        if ($validated['type'] === 'LOG' && $request->hasFile('evidence_file')) {
            $file = $request->file('evidence_file');
            $fileName = $file->getClientOriginalName();
            $sizeBytes = $file->getSize();
            $filePath = $file->store('evidences/' . $incident->id, 'local');
            $extension = strtolower($file->getClientOriginalExtension());
            $caption = trim((string) ($validated['caption'] ?? ''));
            $maxBytes = 1024 * 1024; // 1MB

            if ($this->documentTextExtractor->isImageExtension($extension)) {
                // Gambar tidak dikirim ke AI eksternal (NFR-18); hanya caption investigator yang disensor PII & dianalisis AI
                $content = $caption !== ''
                    ? "[Image Evidence: {$fileName}]\n\nInvestigator Description:\n{$caption}"
                    : "[Image Evidence: {$fileName} securely archived on server.]";
            } elseif ($extension === 'pdf') {
                $extracted = $this->documentTextExtractor->extractFromPdf($file->getRealPath(), $fileName, $maxBytes);
                $content = $caption !== '' ? "Investigator Note: {$caption}\n\n{$extracted}" : $extracted;
            } elseif ($extension === 'docx') {
                $extracted = $this->documentTextExtractor->extractFromDocx($file->getRealPath(), $fileName, $maxBytes);
                $content = $caption !== '' ? "Investigator Note: {$caption}\n\n{$extracted}" : $extracted;
            } else {
                // Batasi pembacaan buffer teks maksimal 1MB untuk proteksi RAM server & database
                $rawText = file_get_contents($file->getRealPath(), false, null, 0, $maxBytes);
                if ($sizeBytes > $maxBytes) {
                    $rawText .= "\n\n[Content truncated: log preview capped at 1MB for server memory safety. Complete log archived on disk storage.]";
                }
                $content = $caption !== '' ? "Investigator Note: {$caption}\n\n{$rawText}" : $rawText;
            }
        } else {
            $fileName = 'Investigation Narrative Entry';
            $content = $validated['narrative_content'];
            $sizeBytes = strlen($content ?? '');
        }

        // 1. Masking data pribadi melalui domain service (NFR-18)
        $maskedContent = $this->dataMaskingService->mask($content);

        DB::transaction(function () use ($incident, $validated, $fileName, $filePath, $content, $maskedContent, $sizeBytes, $request) {
            $evidence = Evidence::create([
                'incident_id' => $incident->id,
                'type' => $validated['type'],
                'file_name' => $fileName,
                'file_path' => $filePath,
                'content' => $content,
                'masked_content' => $maskedContent,
                'size_bytes' => $sizeBytes,
                'uploaded_by' => $request->user()->id,
                'uploaded_at' => now(),
            ]);

            // 2. Buat entri audit bahwa bukti fisik/catatan telah diunggah
            TimelineEntry::create([
                'incident_id' => $incident->id,
                'evidence_id' => $evidence->id,
                'event_time' => now(),
                'description' => "Uploaded evidence: {$fileName}",
                'source' => $fileName,
                'origin' => TimelineOrigin::MANUAL,
                'verification_status' => TimelineVerificationStatus::VERIFIED,
                'updated_by' => $request->user()->id,
            ]);

            // 3. Ekstraksi Linimasa Cerdas dengan AI (UC-04 & UC-05)
            // AI membedah isi teks log untuk mengambil timestamp kejadian nyata di dalam file
            $aiEvents = $this->aiService->extractTimeline($maskedContent, $incident, $evidence);

            foreach ($aiEvents as $event) {
                TimelineEntry::create([
                    'incident_id' => $incident->id,
                    'evidence_id' => $evidence->id,
                    'event_time' => $event['event_time'], // Waktu nyata yang tertera di dalam teks log!
                    'description' => $event['description'],
                    'source' => $event['source'] ?? $fileName,
                    'origin' => TimelineOrigin::AI,
                    'verification_status' => TimelineVerificationStatus::NEEDS_CONFIRMATION,
                    'updated_by' => $request->user()->id,
                ]);
            }
        });

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Evidence uploaded. AI has analyzed the log and extracted chronological incident milestones into the timeline.');
    }

    /**
     * Menghapus berkas bukti yang salah unggah beserta file fisiknya (selama insiden belum ditutup).
     */
    public function destroy(\Illuminate\Http\Request $request, int $incidentId, int $evidenceId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);
        $user = $request->user();

        if (! $incident->isAccessibleBy($user)) {
            abort(403, 'You are not assigned to this incident.');
        }

        if (in_array($incident->status, [\App\Enums\IncidentStatus::COMPLETED, \App\Enums\IncidentStatus::NOT_NOTIFIABLE], true)) {
            abort(403, 'Cannot delete evidence from a closed incident.');
        }

        $evidence = Evidence::where('incident_id', $incident->id)->findOrFail($evidenceId);

        if (! $user->isDpo() && $evidence->uploaded_by !== $user->id) {
            abort(403, 'Only the DPO or the original uploader can remove this evidence.');
        }

        $fileName = $evidence->file_name;

        DB::transaction(function () use ($evidence, $incident, $fileName) {
            if ($evidence->file_path) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($evidence->file_path);
            }

            TimelineEntry::where('evidence_id', $evidence->id)->delete();
            $evidence->delete();

            \App\Services\AuditLogger::record(
                action: 'evidence_deleted',
                entityType: 'Evidence',
                entityId: $evidence->id,
                incidentId: $incident->id,
                detail: ['file_name' => $fileName]
            );
        });

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', "Evidence \"{$fileName}\" has been removed.");
    }

    /**
     * Menyajikan berkas gambar bukti secara aman hanya bagi pengguna yang berhak mengakses insiden.
     */
    public function preview(\Illuminate\Http\Request $request, int $incidentId, int $evidenceId): Response
    {
        $incident = Incident::findOrFail($incidentId);

        if (! $incident->isAccessibleBy($request->user())) {
            abort(403, 'You are not authorized to view this evidence.');
        }

        $evidence = Evidence::where('incident_id', $incident->id)->findOrFail($evidenceId);

        if (! $evidence->file_path || ! \Illuminate\Support\Facades\Storage::disk('local')->exists($evidence->file_path)) {
            abort(404);
        }

        return \Illuminate\Support\Facades\Storage::disk('local')->response($evidence->file_path);
    }
}