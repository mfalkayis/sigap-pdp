<?php

namespace Tests\Feature;

use App\Enums\AssessmentDecision;
use App\Enums\HarmCategory;
use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentTest extends TestCase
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
            'code' => 'INC-2026-088',
            'title' => 'Customer Portal Data Extraction',
            'discovered_at' => now(),
            'affected_system' => 'Customer DB',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'estimated_affected' => 450,
            'description' => 'Suspicious bulk query on customer accounts.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $this->dpo->id,
        ]);
    }

    /**
     * Skenario 1: DPO dapat menetapkan jumlah resmi individu terdampak (UC-17 & Aturan 2.7.1).
     */
    public function test_dpo_can_confirm_affected_individuals_count(): void
    {
        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/confirm-affected", [
            'confirmed_affected' => 520,
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $this->assertDatabaseHas('incidents', [
            'id' => $this->incident->id,
            'confirmed_affected' => 520,
            'involves_personal_data' => PersonalDataInvolvement::YES->value,
            'confirmed_by' => $this->dpo->id,
        ]);

        $this->assertDatabaseHas('timeline_entries', [
            'incident_id' => $this->incident->id,
            'description' => 'DPO confirmed 520 individuals affected by the breach.',
        ]);
    }

    /**
     * Skenario 2: Asesmen terkunci sebelum jumlah individu terkonfirmasi diisi DPO (Aturan 2.7.1).
     */
    public function test_assessment_locked_until_confirmed_affected_count_is_set(): void
    {
        $this->assertNull($this->incident->confirmed_affected);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/assessments", [
            'data_categories' => ['BASIC_METRICS'],
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $response->assertSessionHas('error');
        $this->assertDatabaseEmpty('assessments');
    }

    /**
     * Skenario 3: Aturan ambang 500+ otomatis memicu rekomendasi NOTIFIABLE (Aturan 2.7.1).
     */
    public function test_assessment_recommends_notifiable_when_500_individuals_threshold_met(): void
    {
        $this->incident->update(['confirmed_affected' => 500]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/assessments", [
            'data_categories' => ['BASIC_METRICS'],
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");
        $this->assertDatabaseHas('assessments', [
            'incident_id' => $this->incident->id,
            'individuals_affected' => 500,
            'notifiable_status' => 'NOTIFIABLE',
            'recommended_significant_harm' => false,
        ]);

        $this->assertDatabaseHas('incidents', [
            'id' => $this->incident->id,
            'status' => IncidentStatus::AWAITING_MANUAL_DECISION->value,
        ]);
    }

    /**
     * Skenario 4: Kategori data berisiko tinggi menghasilkan skor >= 0.70 dan rekomendasi Significant Harm (Aturan 2.7.2).
     */
    public function test_assessment_calculates_high_harm_score_for_credentials_and_financial_data(): void
    {
        // Jumlah di bawah 500, namun memuat data sensitif
        $this->incident->update(['confirmed_affected' => 25]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/assessments", [
            'data_categories' => ['CREDENTIALS', 'FINANCIAL', 'NRIC_PASSPORT'],
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");

        $assessment = Assessment::where('incident_id', $this->incident->id)->first();
        $this->assertNotNull($assessment);
        $this->assertGreaterThanOrEqual(0.70, $assessment->harm_score);
        $this->assertEquals(HarmCategory::HIGH, $assessment->harm_category);
        $this->assertTrue($assessment->recommended_significant_harm);
        $this->assertEquals('NOTIFIABLE', $assessment->notifiable_status);
    }

    /**
     * Skenario 5: Persetujuan DPO menetapkan status NOTIFIABLE dan mengaktifkan tenggat 72 jam (UC-07 & UU PDP).
     */
    public function test_dpo_approval_sets_notifiable_and_activates_72_hour_deadline(): void
    {
        $this->incident->update(['confirmed_affected' => 550]);

        $assessment = Assessment::create([
            'incident_id' => $this->incident->id,
            'individuals_affected' => 550,
            'method' => \App\Enums\AssessmentMethod::RULE,
            'harm_score' => 0.85,
            'harm_category' => HarmCategory::HIGH,
            'ai_reasoning' => 'Meets 500+ statutory threshold.',
            'notifiable_status' => 'NOTIFIABLE',
            'recommended_significant_harm' => true,
        ]);

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/assessments/{$assessment->id}/decide", [
            'decision' => 'APPROVED',
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'decision' => AssessmentDecision::APPROVED->value,
            'decided_by' => $this->dpo->id,
        ]);

        $this->incident->refresh();
        $this->assertEquals(IncidentStatus::NOTIFIABLE, $this->incident->status);
        $this->assertNotNull($this->incident->deadline_at);
        $this->assertGreaterThan(70, $this->incident->remainingHours());
        $this->assertLessThanOrEqual(72, $this->incident->remainingHours());
    }

    /**
     * Skenario 6: DPO dapat melakukan override hasil asesmen disertai alasan resmi (UC-07).
     */
    public function test_dpo_can_override_assessment_with_justification(): void
    {
        $this->incident->update(['confirmed_affected' => 20]);

        $assessment = Assessment::create([
            'incident_id' => $this->incident->id,
            'individuals_affected' => 20,
            'method' => \App\Enums\AssessmentMethod::RULE,
            'harm_score' => 0.25,
            'harm_category' => HarmCategory::LOW,
            'ai_reasoning' => 'Low harm indicated.',
            'notifiable_status' => 'NOT_NOTIFIABLE',
            'recommended_significant_harm' => false,
        ]);

        $overrideReason = 'Organization voluntarily notifies regulator as a precautionary measure.';

        $response = $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/assessments/{$assessment->id}/decide", [
            'decision' => 'OVERRIDDEN',
            'final_notifiable_status' => 'NOTIFIABLE',
            'final_significant_harm' => false,
            'override_reason' => $overrideReason,
        ]);

        $response->assertRedirect("/incidents/{$this->incident->id}");

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'decision' => AssessmentDecision::OVERRIDDEN->value,
            'override_reason' => $overrideReason,
        ]);

        $this->incident->refresh();
        $this->assertEquals(IncidentStatus::NOTIFIABLE, $this->incident->status);
        $this->assertNotNull($this->incident->deadline_at);
    }

    /**
     * Skenario 7: Hak akses - Non-DPO (IT Staff & Management) dilarang menjalankan asesmen (RBAC 403 Forbidden).
     */
    public function test_non_dpo_cannot_run_assessment_or_decide(): void
    {
        $response = $this->actingAs($this->itStaff)->post("/incidents/{$this->incident->id}/confirm-affected", [
            'confirmed_affected' => 100,
        ]);
        $response->assertStatus(403);

        $response = $this->actingAs($this->management)->post("/incidents/{$this->incident->id}/assessments", [
            'data_categories' => ['BASIC_METRICS'],
        ]);
        $response->assertStatus(403);
    }
}
