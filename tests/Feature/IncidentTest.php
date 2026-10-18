<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\UserRole;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skenario 1: Pengguna yang sudah login dapat melihat dasbor ikhtisar insiden (UC-13).
     */
    public function test_authenticated_user_can_view_incidents_overview(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $response = $this->actingAs($user)->get('/incidents');

        $response->assertStatus(200);
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Incidents/Index')
            ->has('stats')
            ->has('incidents')
        );
    }

    /**
     * Skenario 2: DPO dapat membuka form pelaporan insiden baru (UC-03).
     */
    public function test_dpo_can_access_incident_create_page(): void
    {
        $dpo = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $response = $this->actingAs($dpo)->get('/incidents/create');

        $response->assertStatus(200);
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Incidents/Create')
            ->has('nextCode')
        );
    }

    /**
     * Skenario 3: IT Staff juga memiliki hak akses untuk melaporkan insiden baru (UC-03).
     */
    public function test_it_staff_can_access_incident_create_page(): void
    {
        $itStaff = User::factory()->create([
            'role' => UserRole::IT_STAFF,
        ]);

        $response = $this->actingAs($itStaff)->get('/incidents/create');

        $response->assertStatus(200);
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Incidents/Create')
        );
    }

    /**
     * Skenario 4: Role Management dilarang membuka form pembuatan insiden (RBAC 403 Forbidden).
     */
    public function test_management_cannot_access_incident_create_page(): void
    {
        $management = User::factory()->create([
            'role' => UserRole::MANAGEMENT,
        ]);

        $response = $this->actingAs($management)->get('/incidents/create');

        $response->assertStatus(403);
    }

    /**
     * Skenario 5: Berhasil menyimpan insiden baru dengan nomor tiket otomatis.
     */
    public function test_user_can_create_new_incident_successfully(): void
    {
        $dpo = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $response = $this->actingAs($dpo)->post('/incidents', [
            'title' => 'Customer Database Anomaly',
            'discovered_at' => now()->format('Y-m-d H:i:s'),
            'affected_system' => 'Production Database Cluster',
            'involves_personal_data' => 'YES',
            'estimated_affected' => 500,
            'description' => 'Unusual export query detected from internal admin tool.',
        ]);

        $response->assertRedirect('/incidents');
        $this->assertDatabaseHas('incidents', [
            'title' => 'Customer Database Anomaly',
            'affected_system' => 'Production Database Cluster',
            'involves_personal_data' => 'YES',
            'status' => IncidentStatus::UNDER_ASSESSMENT->value,
            'created_by' => $dpo->id,
        ]);

        $incident = Incident::first();
        $this->assertNotNull($incident);
        $this->assertStringStartsWith('INC-', $incident->code);
    }

    /**
     * Skenario 6: Validasi gagal jika kolom wajib kosong.
     */
    public function test_incident_creation_requires_mandatory_fields(): void
    {
        $dpo = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $response = $this->actingAs($dpo)->post('/incidents', []);

        $response->assertSessionHasErrors(['title', 'discovered_at', 'affected_system', 'description', 'involves_personal_data']);
    }
}
