<?php

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\UserRole;
use App\Jobs\AnalyzeEvidenceTimelineJob;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvidenceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skenario 1: Pengguna yang sudah login dapat melihat detail insiden dan linimasa (UC-04, UC-05).
     */
    public function test_authenticated_user_can_view_incident_detail_and_timeline(): void
    {
        $dpo = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $incident = Incident::create([
            'code' => 'INC-2026-001',
            'title' => 'Core Database Unauthorized Access',
            'discovered_at' => now(),
            'affected_system' => 'Auth Microservice',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'estimated_affected' => 1500,
            'description' => 'Unusual spike in administrative token creation.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $dpo->id,
        ]);

        $response = $this->actingAs($dpo)->get("/incidents/{$incident->id}");

        $response->assertStatus(200);
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Incidents/Show')
            ->where('incident.code', 'INC-2026-001')
            ->where('incident.title', 'Core Database Unauthorized Access')
            ->has('incident')
            ->has('dataCategories')
        );
    }

    /**
     * Skenario 2: DPO dan IT Staff dapat mengunggah berkas bukti dan otomatis membuat kronologi (UC-04).
     */
    public function test_dpo_can_upload_log_evidence_and_it_auto_creates_timeline_entry(): void
    {
        Storage::fake('local');

        $dpo = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $incident = Incident::create([
            'code' => 'INC-2026-002',
            'title' => 'Server Compromise Attempt',
            'discovered_at' => now(),
            'affected_system' => 'Edge Nginx Gateway',
            'involves_personal_data' => PersonalDataInvolvement::UNSURE,
            'description' => 'Suspicious reverse proxy traffic.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $dpo->id,
        ]);

        $fakeFile = UploadedFile::fake()->createWithContent('access_audit.log', "2026-10-18 IP 192.168.1.1 GET /api/v1/users 200");

        $response = $this->actingAs($dpo)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'LOG',
            'evidence_file' => $fakeFile,
        ]);

        $response->assertRedirect("/incidents/{$incident->id}");
        $this->assertDatabaseHas('evidences', [
            'incident_id' => $incident->id,
            'type' => EvidenceType::LOG->value,
            'file_name' => 'access_audit.log',
            'uploaded_by' => $dpo->id,
        ]);

        $this->assertDatabaseHas('timeline_entries', [
            'incident_id' => $incident->id,
            'description' => 'Uploaded evidence: access_audit.log',
            'updated_by' => $dpo->id,
        ]);
    }

    /**
     * Skenario 3: Sanitasi PII otomatis (NFR-18) menyamarkan email dan nomor identitas pada konten bukti.
     */
    public function test_evidence_sanitizes_personal_identifiable_information(): void
    {
        $itStaff = User::factory()->create([
            'role' => UserRole::IT_STAFF,
        ]);

        $incident = Incident::create([
            'code' => 'INC-2026-003',
            'title' => 'Support Portal Exfiltration',
            'discovered_at' => now(),
            'affected_system' => 'CRM Support Desk',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Data leak via unauthenticated ticket export.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $itStaff->id,
        ]);

        $rawNarrative = "Customer user john.doe@example.com with NIK 3201012345670001, NRIC S1234567A, card 4532-1234-5678-9012, and phone +62 812-3456-7890 was queried.";

        $response = $this->actingAs($itStaff)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'NARRATIVE',
            'narrative_content' => $rawNarrative,
        ]);

        $response->assertRedirect("/incidents/{$incident->id}");

        $this->assertDatabaseHas('evidences', [
            'incident_id' => $incident->id,
            'type' => EvidenceType::NARRATIVE->value,
        ]);

        $evidence = $incident->evidences()->first();
        $this->assertNotNull($evidence);
        $this->assertStringNotContainsString('john.doe@example.com', $evidence->masked_content);
        $this->assertStringContainsString('j***@example.com', $evidence->masked_content);
        $this->assertStringNotContainsString('S1234567A', $evidence->masked_content);
        $this->assertStringNotContainsString('4532-1234-5678-9012', $evidence->masked_content);
        $this->assertStringNotContainsString('+62 812-3456-7890', $evidence->masked_content);
    }

    /**
     * Skenario 4: Role Management dilarang mengunggah berkas bukti (RBAC 403 Forbidden).
     */
    public function test_management_cannot_upload_evidence(): void
    {
        $mgmt = User::factory()->create([
            'role' => UserRole::MANAGEMENT,
        ]);

        $incident = Incident::create([
            'code' => 'INC-2026-004',
            'title' => 'Billing System Discrepancy',
            'discovered_at' => now(),
            'affected_system' => 'Billing Engine',
            'involves_personal_data' => PersonalDataInvolvement::NO,
            'description' => 'Billing webhook failure.',
            'status' => IncidentStatus::LOGGED_NO_PERSONAL_DATA,
            'created_by' => $mgmt->id,
        ]);

        $response = $this->actingAs($mgmt)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'NARRATIVE',
            'narrative_content' => 'Management attempt to upload evidence.',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Skenario 5: Berkas log berukuran besar (> 1MB) dibatasi buffer pratinjaunya demi proteksi memori (NFR-Memory Safety).
     */
    public function test_large_log_file_preview_is_safely_truncated_at_one_megabyte(): void
    {
        Storage::fake('local');

        $dpo = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $incident = Incident::create([
            'code' => 'INC-2026-005',
            'title' => 'Massive Traffic Spike Anomaly',
            'discovered_at' => now(),
            'affected_system' => 'Load Balancer Cluster',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => '1.5MB syslog dump with potential IP and user traces.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $dpo->id,
        ]);

        // Generate ~1.2 MB log file
        $largeContent = str_repeat("2026-10-18 21:00:00 [ALERT] Anomaly probe from user u123@example.com on port 443\n", 15000);
        $this->assertGreaterThan(1024 * 1024, strlen($largeContent));

        $fakeFile = UploadedFile::fake()->createWithContent('massive_access.log', $largeContent);

        $response = $this->actingAs($dpo)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'LOG',
            'evidence_file' => $fakeFile,
        ]);

        $response->assertRedirect("/incidents/{$incident->id}");

        $evidence = $incident->evidences()->first();
        $this->assertNotNull($evidence);
        $this->assertGreaterThan(1024 * 1024, $evidence->size_bytes);
        $this->assertStringContainsString('[Content truncated: log preview capped at 1MB for server memory safety', $evidence->content);
        $this->assertStringContainsString('u***@example.com', $evidence->masked_content);
        Storage::disk('local')->assertExists($evidence->file_path);
    }

    /**
     * Skenario 6: DPO dapat mengunggah screenshot gambar + caption (caption disensor PII & gambar dapat dipreview aman).
     */
    public function test_dpo_can_upload_image_evidence_with_caption_and_preview_securely(): void
    {
        Storage::fake('local');

        $dpo = User::factory()->create(['role' => UserRole::DPO]);

        $incident = Incident::create([
            'code' => 'INC-2026-006',
            'title' => 'SIEM Alert Screenshot Case',
            'discovered_at' => now(),
            'affected_system' => 'SIEM Console',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Screenshot captured during triage.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $dpo->id,
        ]);

        $imageFile = UploadedFile::fake()->image('siem_alert.png', 200, 100);

        $this->actingAs($dpo)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'LOG',
            'evidence_file' => $imageFile,
            'caption' => 'At 2026-12-13 01:00 UTC dashboard showed unauthorized export for alice.smith@example.com.',
        ])->assertRedirect("/incidents/{$incident->id}");

        $evidence = $incident->evidences()->firstOrFail();
        $this->assertStringContainsString('[Image Evidence: siem_alert.png]', $evidence->masked_content);
        $this->assertStringNotContainsString('alice.smith@example.com', $evidence->masked_content);
        $this->assertStringContainsString('a***@example.com', $evidence->masked_content);

        $this->actingAs($dpo)
            ->get("/incidents/{$incident->id}/evidence/{$evidence->id}/preview")
            ->assertOk();
    }

    /**
     * Skenario 7: DPO dapat mengunggah dokumen Word (.docx) dan teks paragrafnya diekstrak serta disensor PII.
     */
    public function test_dpo_can_upload_docx_evidence_and_text_is_extracted_and_masked(): void
    {
        Storage::fake('local');

        $dpo = User::factory()->create(['role' => UserRole::DPO]);

        $incident = Incident::create([
            'code' => 'INC-2026-007',
            'title' => 'Vendor Forensic DOCX Report',
            'discovered_at' => now(),
            'affected_system' => 'Vendor API',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Vendor submitted forensic summary as DOCX.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $dpo->id,
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'docx_test_');
        $zip = new \ZipArchive();
        $zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString(
            'word/document.xml',
            '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Forensic summary: exposed user bob.jones@example.com on 2026-12-13.</w:t></w:r></w:p></w:body></w:document>'
        );
        $zip->close();

        $docxFile = new UploadedFile($tmpPath, 'vendor_report.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $this->actingAs($dpo)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'LOG',
            'evidence_file' => $docxFile,
        ])->assertRedirect("/incidents/{$incident->id}");

        $evidence = $incident->evidences()->firstOrFail();
        $this->assertStringContainsString('Forensic summary: exposed user', $evidence->masked_content);
        $this->assertStringNotContainsString('bob.jones@example.com', $evidence->masked_content);
        $this->assertStringContainsString('b***@example.com', $evidence->masked_content);

        @unlink($tmpPath);
    }

    /**
     * Skenario 8: Upload bukti log melempar ekstraksi AI ke background queue (non-blocking),
     * sedangkan gambar tanpa caption langsung skip AI agar instan dan hemat kuota.
     */
    public function test_upload_dispatches_background_ai_job_and_skips_captionless_image(): void
    {
        Storage::fake('local');
        Queue::fake();

        $dpo = User::factory()->create(['role' => UserRole::DPO]);

        $incident = Incident::create([
            'code' => 'INC-2026-008',
            'title' => 'Async Queue Evidence Test',
            'discovered_at' => now(),
            'affected_system' => 'API Gateway',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Verifying async background job dispatch on evidence upload.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $dpo->id,
        ]);

        // 1. Log file -> dispatches AnalyzeEvidenceTimelineJob
        $logFile = UploadedFile::fake()->createWithContent('app.log', '2026-12-13 02:00:00 Unauthorized export attempt');
        $this->actingAs($dpo)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'LOG',
            'evidence_file' => $logFile,
        ])->assertRedirect("/incidents/{$incident->id}");

        $logEvidence = $incident->evidences()->where('file_name', 'app.log')->firstOrFail();
        $this->assertSame('PENDING', $logEvidence->ai_status);
        Queue::assertPushed(AnalyzeEvidenceTimelineJob::class, fn ($job) => $job->evidenceId === $logEvidence->id);

        // 2. Captionless image -> skips AI completely
        $imgFile = UploadedFile::fake()->image('evidence_only.png', 100, 100);
        $this->actingAs($dpo)->post("/incidents/{$incident->id}/evidence", [
            'type' => 'LOG',
            'evidence_file' => $imgFile,
        ])->assertRedirect("/incidents/{$incident->id}");

        $imgEvidence = $incident->evidences()->where('file_name', 'evidence_only.png')->firstOrFail();
        $this->assertSame('SKIPPED', $imgEvidence->ai_status);
        Queue::assertPushedTimes(AnalyzeEvidenceTimelineJob::class, 1);
    }
}
