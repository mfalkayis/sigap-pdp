<?php

namespace Tests\Feature;

use App\Enums\AiFeature;
use App\Enums\AiRequestStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Enums\UserRole;
use App\Models\AiRequestLog;
use App\Models\Incident;
use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiTimelineExtractionTest extends TestCase
{
    use RefreshDatabase;

    protected User $dpo;
    protected Incident $incident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dpo = User::factory()->create(['role' => UserRole::DPO]);

        $this->incident = Incident::create([
            'code' => 'INC-2026-700',
            'title' => 'Firewall & Database Breach Investigation',
            'discovered_at' => now(),
            'affected_system' => 'Edge Gateway & MySQL',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Forensic log analysis underway.',
            'status' => 'UNDER_ASSESSMENT',
            'created_by' => $this->dpo->id,
        ]);
    }

    /**
     * Skenario: AI mengekstrak tanggal nyata dari dalam teks berkas log dan mencatat log audit pemanggilan AI (UC-04, UC-05, NFR-16).
     */
    public function test_ai_extracts_real_incident_timestamps_from_log_and_creates_ai_audit_log(): void
    {
        Storage::fake('local');

        // Simulasi teks file log server yang memuat timestamp nyata di masa lalu
        $logContent = <<<LOG
2026-10-25 01:14:02 Anomaly ingress port sweep detected from IP 203.0.113.19
2026-10-25 02:40:15 Unauthorized administrative query executed on customer_accounts table
2026-10-25 03:10:00 Exfiltration completed: 12,000 PII records transferred
LOG;

        $fakeFile = UploadedFile::fake()->createWithContent('security_breach.log', $logContent);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/evidence", [
            'type' => 'LOG',
            'evidence_file' => $fakeFile,
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");

        // 1. Verifikasi entri linimasa bertanda 'AI' dengan tanggal nyata dari dalam log
        $this->assertDatabaseHas('timeline_entries', [
            'incident_id' => $this->incident->id,
            'origin' => TimelineOrigin::AI->value,
            'verification_status' => TimelineVerificationStatus::NEEDS_CONFIRMATION->value,
            'event_time' => '2026-10-25 01:14:02',
        ]);

        $this->assertDatabaseHas('timeline_entries', [
            'incident_id' => $this->incident->id,
            'origin' => TimelineOrigin::AI->value,
            'verification_status' => TimelineVerificationStatus::NEEDS_CONFIRMATION->value,
            'event_time' => '2026-10-25 02:40:15',
        ]);

        // 2. Verifikasi tabel audit komunikasi AI mencatat eksekusi ini (NFR-16 & SDD 3.5.11)
        $this->assertDatabaseHas('ai_request_logs', [
            'incident_id' => $this->incident->id,
            'feature' => AiFeature::TIMELINE_EXTRACTION->value,
            'status' => AiRequestStatus::SUCCESS->value,
        ]);

        $aiLog = AiRequestLog::where('incident_id', $this->incident->id)->first();
        $this->assertNotNull($aiLog);
        $this->assertGreaterThan(0, $aiLog->prompt_tokens);
        $this->assertGreaterThan(0, $aiLog->latency_ms);
    }
}