<?php

namespace App\Http\Controllers;

use App\Enums\EvidenceType;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Models\Evidence;
use App\Models\Incident;
use App\Models\TimelineEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvidenceController extends Controller
{
    /**
     * Menyimpan berkas bukti atau catatan narasi ke dalam insiden (UC-04).
     */
    public function store(Request $request, int $incidentId): RedirectResponse
    {
        $incident = Incident::findOrFail($incidentId);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:LOG,NARRATIVE'],
            'evidence_file' => ['nullable', 'file', 'max:10240', 'required_if:type,LOG'], // Maks 10MB
            'narrative_content' => ['nullable', 'string', 'required_if:type,NARRATIVE'],
        ]);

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

            if ($extension === 'pdf') {
                $content = "[Binary Document: {$fileName} safely archived to storage path {$filePath}]";
            } else {
                // Batasi pembacaan buffer teks maksimal 1MB untuk proteksi RAM server & database
                $maxBytes = 1024 * 1024; // 1MB
                $content = file_get_contents($file->getRealPath(), false, null, 0, $maxBytes);
                if ($sizeBytes > $maxBytes) {
                    $content .= "\n\n[Content truncated: log preview capped at 1MB for server memory safety. Complete log archived on disk storage.]";
                }
            }
        } else {
            $fileName = 'Investigation Narrative Entry';
            $content = $validated['narrative_content'];
            $sizeBytes = strlen($content ?? '');
        }

        // Masking data pribadi sebelum disimpan ke masked_content (NFR-18)
        $maskedContent = $this->maskPersonalData($content);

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

            // Buat entri kronologi awal yang terhubung ke bukti ini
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
        });

        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Evidence has been successfully recorded and added to the incident timeline.');
    }

    /**
     * Masking data sensitif (email, nomor identitas) untuk kepatuhan privasi AI (NFR-18).
     */
    protected function maskPersonalData(?string $text): ?string
    {
        if (! $text) {
            return null;
        }

        // Mask email: user@example.com -> u***@example.com
        $text = preg_replace_callback('/([a-zA-Z0-9_\-\.]+)@([a-zA-Z0-9_\-\.]+)/', function ($matches) {
            return substr($matches[1], 0, 1) . '***@' . $matches[2];
        }, $text);

        // Mask deretan angka panjang (nomor telepon, NIK, identitas): 12345678 -> 1234****
        $text = preg_replace('/\b(\d{4})\d{4,12}(\d{2})\b/', '$1******$2', $text);

        return $text;
    }
}
