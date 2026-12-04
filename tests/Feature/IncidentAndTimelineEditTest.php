<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Enums\UserRole;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentAndTimelineEditTest extends TestCase
{
    use RefreshDatabase;

    protected User $dpo;
    protected User $assignedIt;
    protected User $unassignedIt;
    protected Incident $incident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dpo = User::factory()->create(['role' => UserRole::DPO, 'is_active' => true]);
        $this->assignedIt = User::factory()->create(['role' => UserRole::IT_STAFF, 'is_active' => true]);
        $this->unassignedIt = User::factory()->create(['role' => UserRole::IT_STAFF, 'is_active' => true]);

        $this->incident = Incident::create([
            'code' => 'INC-2026-990',
            'title' => 'Customer API Leak',
            'discovered_at' => now(),
            'affected_system' => 'API v1',
            'involves_personal_data' => PersonalDataInvolvement::UNSURE,
            'estimated_affected' => 100,
            'description' => 'Initial report.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $this->dpo->id,
        ]);

        IncidentAssignment::create([
            'incident_id' => $this->incident->id,
            'user_id' => $this->assignedIt->id,
            'assigned_by' => $this->dpo->id,
            'assigned_at' => now(),
        ]);
    }

    /**
     * UC-17: DPO & IT Staff yang ditugaskan dapat mengubah detail insiden, mencatat audit log, dan memvalidasi angka negatif.
     */
    public function test_assigned_staff_and_dpo_can_edit_incident_and_negative_estimate_is_rejected(): void
    {
        // Angka negatif ditolak dengan pesan SRS UC-17
        $this->actingAs($this->assignedIt)->put("/incidents/{$this->incident->id}", [
            'affected_system' => 'API v2',
            'description' => 'Updated investigation details.',
            'estimated_affected' => -5,
        ])->assertSessionHasErrors([
            'estimated_affected' => 'Enter a whole number of 0 or more.',
        ]);

        // IT Staff tidak ditugaskan -> 403 Forbidden
        $this->actingAs($this->unassignedIt)->put("/incidents/{$this->incident->id}", [
            'affected_system' => 'Tamper',
            'description' => 'Tamper',
        ])->assertForbidden();

        // DPO mengubah detail + penanda PII -> tersimpan & tercatat di audit_logs
        $this->actingAs($this->dpo)->put("/incidents/{$this->incident->id}", [
            'affected_system' => 'API Gateway v2 & Auth Redis',
            'description' => 'Confirmed token leakage in logs.',
            'estimated_affected' => 750,
            'involves_personal_data' => 'YES',
        ])->assertRedirect("/incidents/{$this->incident->id}");

        $this->incident->refresh();
        $this->assertEquals('API Gateway v2 & Auth Redis', $this->incident->affected_system);
        $this->assertEquals(750, $this->incident->estimated_affected);
        $this->assertEquals(PersonalDataInvolvement::YES, $this->incident->involves_personal_data);
        $this->assertDatabaseHas('audit_logs', ['action' => 'incident_updated']);
    }

    /**
     * UC-18: DPO & IT Staff yang ditugaskan dapat menambah serta mengubah entri linimasa manual, dan terkunci saat Completed.
     */
    public function test_manual_timeline_add_and_edit_works_and_locks_when_incident_completed(): void
    {
        $this->actingAs($this->assignedIt)->post("/incidents/{$this->incident->id}/timeline", [
            'event_time' => '2026-10-25 04:15:00',
            'source' => 'SOC Firewall Console',
            'description' => 'Outbound exfiltration IP blocked at perimeter.',
        ])->assertRedirect("/incidents/{$this->incident->id}");

        $entry = TimelineEntry::where('incident_id', $this->incident->id)->first();
        $this->assertNotNull($entry);
        $this->assertEquals(TimelineOrigin::MANUAL, $entry->origin);
        $this->assertEquals(TimelineVerificationStatus::VERIFIED, $entry->verification_status);

        // Edit entri oleh DPO
        $this->actingAs($this->dpo)->put("/incidents/{$this->incident->id}/timeline/{$entry->id}", [
            'event_time' => '2026-10-25 04:20:00',
            'source' => 'SOC Verified Ticket #44',
            'description' => 'Outbound exfiltration IP permanently blacklisted.',
        ])->assertRedirect("/incidents/{$this->incident->id}");

        $this->assertEquals('Outbound exfiltration IP permanently blacklisted.', $entry->fresh()->description);
        $this->assertDatabaseHas('audit_logs', ['action' => 'timeline_entry_updated']);

        // Saat status insiden COMPLETED -> halaman bersifat read-only (403)
        $this->incident->update(['status' => IncidentStatus::COMPLETED, 'completed_at' => now()]);

        $this->actingAs($this->dpo)->post("/incidents/{$this->incident->id}/timeline", [
            'event_time' => now()->toDateTimeString(),
            'description' => 'Should be blocked because incident is completed.',
        ])->assertForbidden();
    }
}
