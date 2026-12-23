<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skenario 1: Halaman login dapat ditampilkan.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Auth/Login')
        );
    }

    /**
     * Skenario 2: Pengguna dapat login dengan data yang benar (Happy Path).
     */
    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'dpo@sigap.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::DPO,
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'dpo@sigap.test',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    /**
     * Skenario 3: Pengguna gagal login dengan password salah (Negative Case).
     */
    public function test_user_cannot_login_with_incorrect_password(): void
    {
        $user = User::factory()->create([
            'email' => 'dpo@sigap.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::DPO,
        ]);

        $response = $this->post('/login', [
            'email' => 'dpo@sigap.test',
            'password' => 'passwordsalah',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Skenario 4: Akun nonaktif tidak boleh diizinkan login (Security Rule).
     */
    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@sigap.test',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@sigap.test',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Skenario 5: Akun terkunci setelah 5x percobaan login salah (Lockout 15 Menit).
     */
    public function test_user_is_locked_out_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'dpo@sigap.test',
            'password' => Hash::make('password123'),
            'failed_attempts' => 4,
        ]);

        // Percobaan ke-5 yang gagal
        $response = $this->post('/login', [
            'email' => 'dpo@sigap.test',
            'password' => 'passwordsalah',
        ]);

        $user->refresh();

        $this->assertEquals(5, $user->failed_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->isLocked());
    }

    /**
     * Skenario 6: Pengguna dapat keluar sistem (Logout).
     */
    public function test_user_can_logout(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::DPO,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Skenario 7: Pengguna belum login dilarang mengakses dashboard.
     */
    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    /**
     * Skenario 8: Rate limiting IP mengunci akses setelah 5x gagal login berturut-turut.
     */
    public function test_ip_rate_limiting_locks_out_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'random_attacker@example.com',
                'password' => 'wrongpassword',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'random_attacker@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }

    /**
     * Skenario 9: Honeypot anti-bot menolak pendaftaran otomatis bila field tersembunyi website terisi.
     */
    public function test_registration_honeypot_rejects_automated_bot_submission(): void
    {
        $response = $this->post('/register', [
            'website' => 'https://spam-bot.example.com',
            'name' => 'Bot User',
            'email' => 'bot@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('website');
        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    /**
     * Skenario 10: Pengguna dapat mengakses halaman lupa kata sandi dan mereset kata sandi dengan token valid.
     */
    public function test_user_can_reset_password_via_self_service_flow(): void
    {
        $user = User::factory()->create([
            'email' => 'reset_dpo@sigap.test',
            'password' => bcrypt('oldpassword123'),
            'role' => UserRole::DPO,
            'failed_attempts' => 5,
            'locked_until' => now()->addMinutes(15),
        ]);

        $this->get('/forgot-password')->assertOk();

        $token = \Illuminate\Support\Facades\Password::createToken($user);

        $this->get("/reset-password/{$token}?email={$user->email}")->assertOk();

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newsecurepass123',
            'password_confirmation' => 'newsecurepass123',
        ]);

        $response->assertRedirect('/login');
        $user->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecurepass123', $user->password));
        $this->assertEquals(0, $user->failed_attempts);
        $this->assertNull($user->locked_until);
    }
}
