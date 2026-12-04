<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\ReportDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $dpo;
    protected User $itStaff;
    protected User $management;
    protected Incident $incident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dpo = User::factory()->create(['role' => UserRole::DPO, 'is_active' => true]);
        $this->itStaff = User::factory()->create(['role' => UserRole::IT_STAFF, 'is_active' => true]);
        $this->management = User::factory()->create(['role' => UserRole::MANAGEMENT, 'is_active' => true]);

        \App\Models\Subscription::create([
            'user_id' => $this->dpo->id,
            'plan' => \App\Enums\SubscriptionPlan::PREMIUM,
            'started_at' => now(),
            'ends_at' => now()->addDays(30),
        ]);

        $this->incident = Incident::create([
            'code' => 'INC-2026-800',
            'title' => 'Customer Identity Leak Investigation',
            'discovered_at' => now(),
            'affected_system' => 'Identity Service',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Suspicious API scraping activity.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $this->dpo->id,
        ]);
    }

    /**
     * UC-15: DPO dapat melihat halaman pengguna dan membuat akun baru.
     */
    public function test_dpo_can_view_and_create_user_accounts(): void
    {
        $this->actingAs($this->dpo)
            ->get('/users')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Users/Index')->has('users'));

        $response = $this->actingAs($this->dpo)->post('/users', [
            'name' => 'Rina Forensics',
            'email' => 'rina@sigap-pdp.local',
            'role' => UserRole::IT_STAFF->value,
            'password' => 'SecretPass123',
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', [
            'email' => 'rina@sigap-pdp.local',
            'role' => UserRole::IT_STAFF->value,
            'is_active' => true,
        ]);
    }

    /**
     * UC-15 Exception: Email duplikat mengembalikan pesan SRS 'This email is already registered.'.
     */
    public function test_duplicate_email_returns_srs_error_message(): void
    {
        $response = $this->actingAs($this->dpo)->post('/users', [
            'name' => 'Duplicate User',
            'email' => $this->itStaff->email,
            'role' => UserRole::IT_STAFF->value,
            'password' => 'SecretPass123',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'This email is already registered.',
        ]);
    }

    /**
     * UC-15 Exception: Dilarang menonaktifkan atau menurunkan role DPO aktif terakhir.
     */
    public function test_cannot_deactivate_or_demote_last_active_dpo(): void
    {
        // Coba nonaktifkan DPO satu-satunya
        $response = $this->actingAs($this->dpo)->post("/users/{$this->dpo->id}/toggle-active");
        $response->assertRedirect('/users');
        $response->assertSessionHas('error', 'At least one active DPO is required.');

        $this->dpo->refresh();
        $this->assertTrue($this->dpo->is_active);

        // Coba ubah role DPO satu-satunya menjadi IT_STAFF
        $demoteResponse = $this->actingAs($this->dpo)->put("/users/{$this->dpo->id}", [
            'name' => $this->dpo->name,
            'email' => $this->dpo->email,
            'role' => UserRole::IT_STAFF->value,
        ]);
        $demoteResponse->assertRedirect('/users');
        $demoteResponse->assertSessionHas('error', 'At least one active DPO is required.');
    }

    /**
     * UC-15 RBAC: Non-DPO ditolak mengakses manajemen pengguna.
     */
    public function test_non_dpo_cannot_access_user_management(): void
    {
        $this->actingAs($this->itStaff)->get('/users')->assertForbidden();
        $this->actingAs($this->management)->get('/users')->assertForbidden();
    }

    /**
     * UC-16: Pembatasan akses IT Staff berdasarkan penugasan & pencabutan seketika tanpa menghapus bukti lama.
     */
    public function test_dpo_can_assign_and_revoke_it_staff_and_access_is_enforced(): void
    {
        // 1. Sebelum ditugaskan, IT Staff ditolak melihat detail maupun unggah bukti
        $this->actingAs($this->itStaff)
            ->get("/incidents/{$this->incident->id}")
            ->assertForbidden();

        $this->actingAs($this->itStaff)
            ->post("/incidents/{$this->incident->id}/evidence", [
                'type' => 'NARRATIVE',
                'narrative_content' => 'Attempted upload while unassigned.',
            ])
            ->assertForbidden();

        // 2. DPO menugaskan IT Staff ke insiden
        $assignRes = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/assignments", [
            'user_id' => $this->itStaff->id,
        ]);
        $assignRes->assertRedirect("/incidents/{$this->incident->id}");

        $assignment = IncidentAssignment::where('incident_id', $this->incident->id)
            ->where('user_id', $this->itStaff->id)
            ->first();
        $this->assertNotNull($assignment);
        $this->assertNull($assignment->revoked_at);

        // 3. Sekarang IT Staff dapat membuka insiden & mengunggah bukti
        $this->actingAs($this->itStaff)
            ->get("/incidents/{$this->incident->id}")
            ->assertOk();

        $this->actingAs($this->itStaff)
            ->post("/incidents/{$this->incident->id}/evidence", [
                'type' => 'NARRATIVE',
                'narrative_content' => 'Verified firewall ingress rule breach.',
            ])
            ->assertRedirect("/incidents/{$this->incident->id}");

        // 4. DPO mencabut penugasan -> akses IT Staff terputus seketika, namun bukti lama tetap ada
        $this->actingAs($this->dpo)
            ->post("/incidents/{$this->incident->id}/assignments/{$assignment->id}/revoke")
            ->assertRedirect("/incidents/{$this->incident->id}");

        $this->actingAs($this->itStaff)
            ->get("/incidents/{$this->incident->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('evidences', [
            'incident_id' => $this->incident->id,
            'uploaded_by' => $this->itStaff->id,
        ]);
    }

    /**
     * UC-16 Exception: IT Staff nonaktif tidak dapat ditugaskan.
     */
    public function test_inactive_it_staff_cannot_be_assigned(): void
    {
        $inactiveIt = User::factory()->create([
            'role' => UserRole::IT_STAFF,
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/assignments", [
            'user_id' => $inactiveIt->id,
        ]);

        $response->assertSessionHasErrors(['user_id']);
    }

    /**
     * UC-14: Management hanya melihat executiveSummaryHtml setelah difinalisasi oleh DPO.
     */
    public function test_management_receives_finalized_executive_summary_in_show_view(): void
    {
        // Draf masih berstatus DRAFT -> executiveSummaryHtml masih null
        $draft = ReportDraft::create([
            'incident_id' => $this->incident->id,
            'type' => ReportType::EXECUTIVE,
            'content' => "# Board Executive Briefing\n\nContainment completed.",
            'status' => ReportStatus::DRAFT,
            'created_by' => $this->dpo->id,
        ]);

        $this->actingAs($this->management)
            ->get("/incidents/{$this->incident->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Incidents/Show')
                ->where('executiveSummaryHtml', null)
            );

        // Setelah DPO memfinalisasi draf -> executiveSummaryHtml berisi HTML ringkasan
        $draft->update(['status' => ReportStatus::FINAL, 'finalized_by' => $this->dpo->id]);

        $this->actingAs($this->management)
            ->get("/incidents/{$this->incident->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Incidents/Show')
                ->where('executiveSummaryHtml', fn ($html) => is_string($html) && str_contains($html, 'Board Executive Briefing'))
            );
    }

    /**
     * Edit User hanya mengubah Name dan Role; email tidak dapat diubah.
     */
    public function test_user_update_locks_email_and_only_updates_name_and_role(): void
    {
        $originalEmail = $this->itStaff->email;

        $this->actingAs($this->dpo)
            ->put("/users/{$this->itStaff->id}", [
                'name' => 'Updated IT Staff Name',
                'email' => 'hacked-email@example.com',
                'role' => UserRole::MANAGEMENT->value,
            ])
            ->assertRedirect('/users');

        $this->itStaff->refresh();
        $this->assertEquals('Updated IT Staff Name', $this->itStaff->name);
        $this->assertEquals(UserRole::MANAGEMENT, $this->itStaff->role);
        $this->assertEquals($originalEmail, $this->itStaff->email);
    }

    /**
     * DPO dapat menghapus bukti yang salah unggah dan tercatat di audit_logs.
     */
    public function test_dpo_can_delete_uploaded_evidence(): void
    {
        $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/evidence", [
            'type' => 'NARRATIVE',
            'narrative_content' => 'Mistakenly uploaded note.',
        ])->assertRedirect("/incidents/{$this->incident->id}");

        $evidence = $this->incident->evidences()->first();
        $this->assertNotNull($evidence);

        $this->actingAs($this->dpo)
            ->delete("/incidents/{$this->incident->id}/evidence/{$evidence->id}")
            ->assertRedirect("/incidents/{$this->incident->id}");

        $this->assertDatabaseMissing('evidences', ['id' => $evidence->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'evidence_deleted',
            'incident_id' => $this->incident->id,
        ]);
    }
}
