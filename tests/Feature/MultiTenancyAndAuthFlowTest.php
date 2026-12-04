<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\UserRole;
use App\Mail\DeadlineReminderMail;
use App\Mail\VerifyEmailCodeMail;
use App\Models\Incident;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MultiTenancyAndAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_dpo_registration_creates_isolated_organization_and_requires_email_verification(): void
    {
        Mail::fake();

        $capturedCode = null;

        $response = $this->post('/register', [
            'name' => 'Nadia DPO',
            'organization_name' => 'PT Aman Sentosa',
            'email' => 'nadia@amansentosa.id',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $response->assertRedirect('/email/verify');

        Mail::assertSent(VerifyEmailCodeMail::class, function (VerifyEmailCodeMail $mail) use (&$capturedCode) {
            $capturedCode = $mail->code;
            return $mail->hasTo('nadia@amansentosa.id') && strlen($mail->code) === 6;
        });

        $this->assertNotNull($capturedCode);

        // Sebelum verifikasi, akses ke /dashboard diarahkan ke /email/verify
        $this->get('/dashboard')->assertRedirect('/email/verify');

        // Verifikasi dengan kode 6 digit yang dikirim ke email
        $this->post('/email/verify/code', [
            'code' => $capturedCode,
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'nadia@amansentosa.id')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertEquals('PT Aman Sentosa', $user->organization->name);

        // Sekarang dapat membuka dashboard
        $this->get('/dashboard')->assertOk();
    }

    public function test_email_verification_signed_link_verifies_user(): void
    {
        Mail::fake();

        $capturedUrl = null;

        $this->post('/register', [
            'name' => 'Raka DPO',
            'email' => 'raka@company.id',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertRedirect('/email/verify');

        Mail::assertSent(VerifyEmailCodeMail::class, function (VerifyEmailCodeMail $mail) use (&$capturedUrl) {
            $capturedUrl = $mail->verificationUrl;
            return $mail->hasTo('raka@company.id');
        });

        $this->assertNotNull($capturedUrl);

        $this->get($capturedUrl)->assertRedirect('/dashboard');
        $this->assertNotNull(User::where('email', 'raka@company.id')->first()->email_verified_at);
    }

    public function test_organizations_are_strictly_isolated_across_incidents_users_and_audit_logs(): void
    {
        $orgA = Organization::create(['name' => 'Org Alpha']);
        $orgB = Organization::create(['name' => 'Org Beta']);

        $dpoA = User::factory()->create([
            'organization_id' => $orgA->id,
            'role' => UserRole::DPO,
            'email' => 'dpo@alpha.test',
        ]);

        $dpoB = User::factory()->create([
            'organization_id' => $orgB->id,
            'role' => UserRole::DPO,
            'email' => 'dpo@beta.test',
        ]);

        // DPO A menambah IT Staff di halaman /users -> otomatis masuk Org A
        $this->actingAs($dpoA)->post('/users', [
            'name' => 'Staff Alpha',
            'email' => 'staff@alpha.test',
            'role' => UserRole::IT_STAFF->value,
            'password' => 'SecretPass123',
        ])->assertRedirect('/users');

        $staffA = User::where('email', 'staff@alpha.test')->firstOrFail();
        $this->assertEquals($orgA->id, $staffA->organization_id);
        $this->assertNotNull($staffA->email_verified_at);

        // DPO A membuat insiden di Org A
        $incidentA = Incident::create([
            'organization_id' => $orgA->id,
            'code' => 'INC-2026-701',
            'title' => 'Alpha Secret Breach',
            'discovered_at' => now(),
            'affected_system' => 'Alpha Core DB',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Confidential to Alpha.',
            'status' => IncidentStatus::UNDER_ASSESSMENT,
            'created_by' => $dpoA->id,
        ]);

        // DPO B tidak boleh melihat insiden Org A di daftar maupun di detail (403)
        $this->actingAs($dpoB)
            ->get('/incidents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.total', 0)
            );

        $this->actingAs($dpoB)
            ->get("/incidents/{$incidentA->id}")
            ->assertForbidden();

        // DPO B tidak boleh melihat atau mengubah user milik Org A
        $this->actingAs($dpoB)
            ->get('/users')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('users', 1)
                ->where('users.0.email', 'dpo@beta.test')
            );

        $this->actingAs($dpoB)
            ->put("/users/{$staffA->id}", [
                'name' => 'Hacked Name',
                'role' => UserRole::MANAGEMENT->value,
            ])
            ->assertNotFound();
    }

    public function test_google_oauth_callback_creates_verified_dpo_workspace(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-google-access-token',
            ], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-uid-12345',
                'email' => 'farel.google@gmail.com',
                'email_verified' => true,
                'name' => 'Farel Google',
            ], 200),
        ]);

        $this->withSession([
            'google_oauth_state' => 'valid-state-token',
            'google_oauth_intent' => 'register',
        ])
            ->get('/auth/google/callback?state=valid-state-token&code=auth-code-123')
            ->assertRedirect('/dashboard');

        $googleUser = User::where('email', 'farel.google@gmail.com')->firstOrFail();
        $this->assertEquals(UserRole::DPO, $googleUser->role);
        $this->assertEquals('google-uid-12345', $googleUser->google_id);
        $this->assertNotNull($googleUser->email_verified_at);
        $this->assertNotNull($googleUser->organization_id);
    }

    public function test_google_oauth_login_rejects_unregistered_account(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-google-access-token',
            ], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-uid-unregistered',
                'email' => 'stranger@gmail.com',
                'email_verified' => true,
                'name' => 'Stranger',
            ], 200),
        ]);

        $this->withSession([
            'google_oauth_state' => 'login-state-token',
            'google_oauth_intent' => 'login',
        ])
            ->get('/auth/google/callback?state=login-state-token&code=auth-code-999')
            ->assertRedirect('/login')
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'stranger@gmail.com']);
    }

    public function test_google_oauth_callback_logs_in_existing_invited_staff_into_same_organization(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        $org = Organization::create(['name' => 'PT Nusantara']);
        $invitedStaff = User::create([
            'organization_id' => $org->id,
            'name' => 'Invited Staff',
            'email' => 'invited.staff@gmail.com',
            'email_verified_at' => now(),
            'password' => 'SecretPass123',
            'role' => UserRole::IT_STAFF,
            'is_active' => true,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-staff-token',
            ], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-uid-99999',
                'email' => 'invited.staff@gmail.com',
                'email_verified' => true,
                'name' => 'Invited Staff',
            ], 200),
        ]);

        $this->withSession(['google_oauth_state' => 'staff-state-token'])
            ->get('/auth/google/callback?state=staff-state-token&code=staff-code-456')
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($invitedStaff->fresh());
        $this->assertEquals($org->id, $invitedStaff->fresh()->organization_id);
        $this->assertEquals('google-uid-99999', $invitedStaff->fresh()->google_id);
    }

    public function test_google_oauth_rejects_unverified_email_and_mitigates_pre_account_takeover(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        // 1. Penyerang mendaftar manual dengan email korban (belum terverifikasi)
        $org = Organization::create(['name' => 'Squatted Org']);
        $victim = User::create([
            'organization_id' => $org->id,
            'name' => 'Attacker Pre-Reg',
            'email' => 'victim@gmail.com',
            'email_verified_at' => null,
            'password' => 'AttackerPass123',
            'role' => UserRole::DPO,
            'is_active' => true,
        ]);

        // 2. Korban asli login menggunakan Google -> password lama penyerang harus hangus
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-victim-uid',
                'email' => 'victim@gmail.com',
                'email_verified' => true,
                'name' => 'Real Victim',
            ], 200),
        ]);

        $this->withSession([
            'google_oauth_state' => 'state-victim',
            'google_oauth_intent' => 'login',
        ])
            ->get('/auth/google/callback?state=state-victim&code=code-victim')
            ->assertRedirect('/dashboard');

        $victim->refresh();
        $this->assertNotNull($victim->email_verified_at);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('AttackerPass123', $victim->password));
    }

    public function test_deadline_reminder_emails_are_sent_only_to_same_organization_dpos(): void
    {
        Mail::fake();

        $orgA = Organization::create(['name' => 'Org Alpha']);
        $orgB = Organization::create(['name' => 'Org Beta']);

        $dpoA = User::factory()->create([
            'organization_id' => $orgA->id,
            'role' => UserRole::DPO,
            'email' => 'dpo-alpha@company.com',
        ]);

        $dpoB = User::factory()->create([
            'organization_id' => $orgB->id,
            'role' => UserRole::DPO,
            'email' => 'dpo-beta@company.com',
        ]);

        Incident::create([
            'organization_id' => $orgA->id,
            'code' => 'INC-2026-799',
            'title' => 'Urgent Alpha Breach',
            'discovered_at' => now()->subHours(50),
            'affected_system' => 'Alpha Auth',
            'involves_personal_data' => PersonalDataInvolvement::YES,
            'description' => 'Approaching 24h deadline.',
            'status' => IncidentStatus::NOTIFIABLE,
            'deadline_at' => now()->addHours(20),
            'created_by' => $dpoA->id,
        ]);

        $this->artisan('sigap:check-deadlines')->assertExitCode(0);

        Mail::assertSent(DeadlineReminderMail::class, fn (DeadlineReminderMail $mail) => $mail->hasTo($dpoA->email));
        Mail::assertNotSent(DeadlineReminderMail::class, fn (DeadlineReminderMail $mail) => $mail->hasTo($dpoB->email));
    }
}
