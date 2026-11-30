<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\NotificationType;
use App\Enums\PersonalDataInvolvement;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Tests\TestCase;

class AuditAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $dpo;
    protected User $itStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dpo = User::factory()->create(['role' => UserRole::DPO, 'is_active' => true]);
        $this->itStaff = User::factory()->create(['role' => UserRole::IT_STAFF, 'is_active' => true]);
    }

    /**
     * SDD 3.5.10: Tabel audit_logs bersifat append-only (menolak update dan delete).
     */
    public function test_audit_log_is_strictly_append_only_and_immutable(): void
    {
        $log = AuditLogger::record(
            action: 'test_immutable',
            entityType: 'System',
            actorId: $this->dpo->id
        );

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered_action']);
    }

    /**
     * RF-21: Pembuatan insiden otomatis tercatat di audit_logs dan halaman hanya dapat dibuka DPO.
     */
    public function test_critical_actions_record_audit_logs_and_view_is_dpo_only(): void
    {
        $this->actingAs($this->dpo)->post('/incidents', [
            'title' => 'Audit Trail Verification Breach',
            'discovered_at' => now()->format('Y-m-d H:i:s'),
            'affected_system' => 'SSO Gateway',
            'involves_personal_data' => 'YES',
            'estimated_affected' => 1200,
            'description' => 'Credential stuffing detected on SSO endpoint.',
        ])->assertRedirect('/incidents');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $this->dpo->id,
            'action' => 'incident_created',
            'entity_type' => 'Incident',
        ]);

        // DPO dapat melihat halaman Audit Logs
        $this->actingAs($this->dpo)
            ->get('/audit-logs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('AuditLogs/Index')->has('logs'));

        // Non-DPO ditolak
        $this->actingAs($this->itStaff)
            ->get('/audit-logs')
            ->assertForbidden();
    }

    /**
     * UC-19: Scheduler sigap:check-deadlines mengirim notifikasi satu kali per ambang dan mengabaikan insiden Completed.
     */
    public function test_deadline_scheduler_dispatches_unique_alerts_and_ignores_completed_incidents(): void
    {
        Mail::fake();

        $urgentIncident = Incident::create([
            'code' => 'INC-2026-901',
            'title' => 'Urgent 20h Deadline Incident',
            'discovered_at' => now()->subHours(52),
            'affected_system' => 'Core DB',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Active notifiable incident.',
            'status' => IncidentStatus::NOTIFIABLE,
            'deadline_at' => now()->addHours(20), // Masuk ambang <= 24H
            'created_by' => $this->dpo->id,
        ]);

        $completedIncident = Incident::create([
            'code' => 'INC-2026-902',
            'title' => 'Already Closed Incident',
            'discovered_at' => now()->subHours(70),
            'affected_system' => 'Legacy App',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Closed incident.',
            'status' => IncidentStatus::COMPLETED,
            'deadline_at' => now()->addHours(2),
            'completed_at' => now(),
            'created_by' => $this->dpo->id,
        ]);

        // Eksekusi pertama: mengirim 1 peringatan DEADLINE_24H untuk INC-2026-901
        $this->artisan('sigap:check-deadlines')->assertExitCode(0);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->dpo->id,
            'incident_id' => $urgentIncident->id,
            'type' => NotificationType::DEADLINE_24H->value,
        ]);

        $this->assertDatabaseMissing('notifications', [
            'incident_id' => $completedIncident->id,
        ]);

        // Eksekusi kedua (15 menit kemudian): tidak boleh menduplikasi notifikasi yang sama
        $this->artisan('sigap:check-deadlines')->assertExitCode(0);
        $this->assertEquals(1, SystemNotification::where('incident_id', $urgentIncident->id)->count());

        // DPO membaca notifikasi -> ditandai read_at dan diarahkan ke detail insiden
        $notif = SystemNotification::first();
        $this->actingAs($this->dpo)
            ->post("/notifications/{$notif->id}/read")
            ->assertRedirect("/incidents/{$urgentIncident->id}");

        $this->assertNotNull($notif->fresh()->read_at);
    }
}
