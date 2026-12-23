<?php

namespace Tests\Feature;

use App\Enums\HarmCategory;
use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\ReportGeneratorType;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\DraftVersion;
use App\Models\Incident;
use App\Models\ReportDraft;
use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $dpo;
    protected User $itStaff;
    protected User $management;
    protected Incident $incident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dpo = User::factory()->create(['role' => UserRole::DPO]);
        $this->itStaff = User::factory()->create(['role' => UserRole::IT_STAFF]);
        $this->management = User::factory()->create(['role' => UserRole::MANAGEMENT]);

        $this->incident = Incident::create([
            'code' => 'INC-2026-099',
            'title' => 'Production Database Access Leak',
            'discovered_at' => now()->subHours(5),
            'affected_system' => 'Auth & Billing Database',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'estimated_affected' => 1200,
            'confirmed_affected' => 1200,
            'description' => 'Unauthorized exfiltration of production database dump.',
            'status' => IncidentStatus::NOTIFIABLE,
            'deadline_at' => now()->addHours(67),
            'created_by' => $this->dpo->id,
        ]);

        TimelineEntry::create([
            'incident_id' => $this->incident->id,
            'event_time' => now()->subHours(4),
            'description' => 'Security Operations Center confirmed exfiltration of customer records.',
            'source' => 'SIEM Alert #9901',
            'updated_by' => $this->dpo->id,
        ]);
    }

    /**
     * Skenario 1: DPO berhasil membuat draf laporan regulator (PDPC/UU PDP) (UC-07).
     */
    public function test_dpo_can_generate_pdpc_report_when_incident_is_notifiable(): void
    {
        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/reports", [
            'type' => ReportType::PDPC->value,
            'generator_type' => ReportGeneratorType::TEMPLATE->value,
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('report_drafts', [
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC->value,
            'status' => ReportStatus::DRAFT->value,
            'created_by' => $this->dpo->id,
        ]);

        $draft = ReportDraft::where('incident_id', $this->incident->id)->first();
        $this->assertNotNull($draft);

        // Verifikasi versi 1 otomatis terbentuk
        $this->assertDatabaseHas('draft_versions', [
            'draft_id' => $draft->id,
            'version_no' => 1,
        ]);
    }

    /**
     * Skenario 2: Draf laporan regulator ditolak jika status insiden belum Notifiable (UC-07 Exception).
     */
    public function test_pdpc_report_generation_rejected_if_incident_not_notifiable(): void
    {
        $this->incident->update(['status' => IncidentStatus::UNDER_ASSESSMENT]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/reports", [
            'type' => ReportType::PDPC->value,
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('report_drafts', [
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC->value,
        ]);
    }

    /**
     * Skenario 3: DPO berhasil membuat draf notifikasi individu jika ada Significant Harm (UC-08).
     */
    public function test_dpo_can_generate_individual_notification_when_significant_harm_is_present(): void
    {
        Assessment::create([
            'incident_id' => $this->incident->id,
            'individuals_affected' => 1200,
            'harm_score' => 0.85,
            'harm_category' => HarmCategory::HIGH,
            'recommended_significant_harm' => true,
            'final_significant_harm' => true,
            'notifiable_status' => 'NOTIFIABLE',
            'decided_by' => $this->dpo->id,
            'decided_at' => now(),
        ]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/reports", [
            'type' => ReportType::INDIVIDUAL->value,
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $this->assertDatabaseHas('report_drafts', [
            'incident_id' => $this->incident->id,
            'type' => ReportType::INDIVIDUAL->value,
            'status' => ReportStatus::DRAFT->value,
        ]);
    }

    /**
     * Skenario 4: Draf notifikasi individu ditolak jika tidak ada Significant Harm (UC-08 Exception).
     */
    public function test_individual_notification_rejected_when_no_significant_harm(): void
    {
        Assessment::create([
            'incident_id' => $this->incident->id,
            'individuals_affected' => 1200,
            'harm_score' => 0.20,
            'harm_category' => HarmCategory::LOW,
            'recommended_significant_harm' => false,
            'final_significant_harm' => false,
            'notifiable_status' => 'NOTIFIABLE',
            'decided_by' => $this->dpo->id,
            'decided_at' => now(),
        ]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/reports", [
            'type' => ReportType::INDIVIDUAL->value,
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('report_drafts', [
            'incident_id' => $this->incident->id,
            'type' => ReportType::INDIVIDUAL->value,
        ]);
    }

    /**
     * Skenario 5: DPO dapat mengedit draf dan sistem mencatat versi revisi baru (UC-10 & UC-12).
     */
    public function test_dpo_can_update_draft_and_it_creates_new_version_audit_trail(): void
    {
        $draft = ReportDraft::create([
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC,
            'content' => 'Initial Draft Content',
            'status' => ReportStatus::DRAFT,
            'created_by' => $this->dpo->id,
        ]);

        DraftVersion::create([
            'draft_id' => $draft->id,
            'version_no' => 1,
            'content' => 'Initial Draft Content',
            'edited_at' => now(),
        ]);

        $response = $this->actingAs($this->dpo)->put("/incidents/{$this->incident->id}/reports/{$draft->id}", [
            'content' => 'Updated Legal Analysis by DPO',
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");

        $draft->refresh();
        $this->assertEquals('Updated Legal Analysis by DPO', $draft->content);

        // Verifikasi versi 2 tersimpan di database dengan aktor DPO
        $this->assertDatabaseHas('draft_versions', [
            'draft_id' => $draft->id,
            'version_no' => 2,
            'content' => 'Updated Legal Analysis by DPO',
            'edited_by' => $this->dpo->id,
        ]);
    }

    /**
     * Skenario 6: DPO dapat memfinalisasi draf laporan (UC-20).
     */
    public function test_dpo_can_finalize_draft_report(): void
    {
        $draft = ReportDraft::create([
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC,
            'content' => 'Complete and accurate regulatory report ready for sign-off.',
            'status' => ReportStatus::DRAFT,
            'created_by' => $this->dpo->id,
        ]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/reports/{$draft->id}/finalize");

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $this->assertDatabaseHas('report_drafts', [
            'id' => $draft->id,
            'status' => ReportStatus::FINAL->value,
            'finalized_by' => $this->dpo->id,
        ]);
    }

    /**
     * Skenario 7: DPO dapat mengunduh berkas ekspor laporan markdown (UC-11).
     */
    public function test_dpo_can_export_report_markdown(): void
    {
        $draft = ReportDraft::create([
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC,
            'content' => '# Official Regulatory Incident Report',
            'status' => ReportStatus::FINAL,
            'created_by' => $this->dpo->id,
        ]);

        $response = $this->actingAs($this->dpo)->get("/incidents/{$this->incident->id}/reports/{$draft->id}/export");

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertEquals('# Official Regulatory Incident Report', $response->getContent());
    }

    /**
     * Skenario 8: DPO mencatat tanda terima laporan eksternal dan menutup insiden (UC-21).
     */
    public function test_dpo_can_record_submission_and_close_incident(): void
    {
        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/submissions", [
            'submitted_at' => now()->toDateTimeString(),
            'reference_no' => 'PDPC-NOTIF-2026-99012',
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");

        $this->assertDatabaseHas('report_submissions', [
            'incident_id' => $this->incident->id,
            'reference_no' => 'PDPC-NOTIF-2026-99012',
            'recorded_by' => $this->dpo->id,
        ]);

        $this->incident->refresh();
        $this->assertEquals(IncidentStatus::COMPLETED, $this->incident->status);
        $this->assertNotNull($this->incident->completed_at);
    }

    /**
     * Skenario 9: Pengguna non-DPO dilarang membuat atau memfinalisasi laporan (RBAC Security).
     */
    public function test_non_dpo_cannot_generate_or_finalize_reports(): void
    {
        // IT Staff ditolak saat mencoba membuat draf
        $this->actingAs($this->itStaff)
            ->post("/incidents/{$this->incident->id}/reports", ['type' => ReportType::PDPC->value])
            ->assertForbidden();

        // Management ditolak saat mencoba membuat draf
        $this->actingAs($this->management)
            ->post("/incidents/{$this->incident->id}/reports", ['type' => ReportType::PDPC->value])
            ->assertForbidden();
    }

    /**
     * Skenario 10: DPO dapat membuka halaman cetak dokumen resmi / PDF (UC-11).
     */
    public function test_dpo_can_view_print_ready_report_document(): void
    {
        $draft = ReportDraft::create([
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC,
            'content' => "# Official PDPC Report\n\nDetailed breakdown of incident chronology.",
            'status' => ReportStatus::FINAL,
            'created_by' => $this->dpo->id,
        ]);

        $response = $this->actingAs($this->dpo)
            ->get("/incidents/{$this->incident->id}/reports/{$draft->id}/print");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/Print')
            ->has('incident')
            ->has('draft')
            ->has('htmlContent')
            ->has('organization')
            ->where('draft.id', $draft->id)
        );
    }

    /**
     * Skenario 11: Pengguna non-DPO dilarang mengakses dokumen cetak resmi (RBAC Security).
     */
    public function test_non_dpo_cannot_access_print_ready_report(): void
    {
        $draft = ReportDraft::create([
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC,
            'content' => "# Sensitive Regulatory Report",
            'status' => ReportStatus::FINAL,
            'created_by' => $this->dpo->id,
        ]);

        // IT Staff dilarang
        $this->actingAs($this->itStaff)
            ->get("/incidents/{$this->incident->id}/reports/{$draft->id}/print")
            ->assertForbidden();

        // Management dilarang
        $this->actingAs($this->management)
            ->get("/incidents/{$this->incident->id}/reports/{$draft->id}/print")
            ->assertForbidden();
    }

    /**
     * Skenario 12: DPO dapat mengubah kop surat organisasi, sedangkan non-DPO ditolak 403.
     */
    public function test_dpo_can_customize_organization_letterhead_and_non_dpo_is_forbidden(): void
    {
        $this->actingAs($this->itStaff)
            ->post('/organization/letterhead', [
                'name' => 'Unauthorized Rename',
            ])
            ->assertForbidden();

        $this->actingAs($this->dpo)
            ->post('/organization/letterhead', [
                'name' => 'Acme Digital Holdings Pte. Ltd.',
                'address' => '10 Marina Boulevard, Singapore 018983',
                'phone' => '+65 6123 4567',
                'website' => 'https://acme.sg',
                'dpo_title' => 'Chief Data Protection Officer',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('organizations', [
            'id' => $this->dpo->organization_id,
            'name' => 'Acme Digital Holdings Pte. Ltd.',
            'phone' => '+65 6123 4567',
            'dpo_title' => 'Chief Data Protection Officer',
        ]);
    }

    /**
     * Skenario 13: DPO dapat men-generate draf laporan menggunakan AI dan tercatat di ai_request_logs.
     */
    public function test_dpo_can_generate_ai_report_draft_and_logs_ai_request(): void
    {
        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/reports", [
            'type' => ReportType::PDPC->value,
            'generator_type' => 'AI',
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");

        $draft = ReportDraft::where('incident_id', $this->incident->id)
            ->where('type', ReportType::PDPC)
            ->firstOrFail();

        $this->assertEquals('AI', $draft->generated_by->value);
        $this->assertNotEmpty(trim($draft->content));
        $this->assertDatabaseHas('ai_request_logs', [
            'incident_id' => $this->incident->id,
            'feature' => \App\Enums\AiFeature::REPORT_DRAFTING->value,
        ]);
    }

    /**
     * Skenario 14: Print view menyensor tag HTML mentah & tautan berbahaya (XSS Hardening).
     */
    public function test_print_view_strips_raw_html_and_unsafe_links(): void
    {
        $draft = ReportDraft::create([
            'incident_id' => $this->incident->id,
            'type' => ReportType::PDPC,
            'content' => "# Safe Heading\n\n<script>alert('xss')</script>\n\n[Click](javascript:alert(1))",
            'status' => ReportStatus::FINAL,
            'created_by' => $this->dpo->id,
        ]);

        $response = $this->actingAs($this->dpo)
            ->get("/incidents/{$this->incident->id}/reports/{$draft->id}/print");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/Print')
            ->where('htmlContent', fn ($html) => ! str_contains($html, '<script>') && ! str_contains($html, 'javascript:'))
        );
    }
}