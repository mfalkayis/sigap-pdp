<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingAndFaqTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skenario 1: Pengunjung publik (guest) dapat membuka Landing Page di '/' beserta paket Free & Premium (SRS 2.6).
     */
    public function test_public_visitor_can_view_landing_page_with_pricing_plans(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->where('plans.free.price_idr', 0)
            ->where('plans.free.max_active_incidents', 3)
            ->where('plans.premium.price_idr', 199000)
            ->where('plans.premium.max_active_incidents', null)
            ->where('plans.premium.max_active_users', null)
        );
    }

    /**
     * Skenario 1b: Pengunjung publik dapat mendaftar akun DPO baru melalui /register.
     */
    public function test_guest_can_register_new_dpo_account(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Register'));

        $response = $this->post('/register', [
            'name' => 'Farel DPO Baru',
            'email' => 'farel.dpo@company.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $response->assertRedirect('/email/verify');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'farel.dpo@company.com',
            'role' => UserRole::DPO->value,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_registered',
        ]);
    }

    /**
     * Skenario 2: Seluruh pengguna terautentikasi (DPO, IT Staff, Management) dapat membuka halaman FAQ (UC-27 & RF-37).
     */
    public function test_authenticated_roles_can_access_in_app_faq_page(): void
    {
        foreach ([UserRole::DPO, UserRole::IT_STAFF, UserRole::MANAGEMENT] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($user)
                ->get('/faq')
                ->assertOk()
                ->assertInertia(fn ($page) => $page->component('Faq/Index')->has('plans'));
        }
    }

    /**
     * Skenario 3: Pengunjung belum login yang mengakses /faq diarahkan ke halaman login.
     */
    public function test_guest_accessing_in_app_faq_is_redirected_to_login(): void
    {
        $this->get('/faq')->assertRedirect('/login');
    }
}
