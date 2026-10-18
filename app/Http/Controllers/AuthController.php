<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AuthController extends Controller
{
    /**
     * Menampilkan form login (UC-01).
     */
    public function showLoginForm(): InertiaResponse
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Memproses autentikasi pengguna (UC-01).
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());

        // 1. IP-based rate limiting check (OWASP brute force mitigation)
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        // 2. Periksa apakah akun sedang terkunci di level pengguna (locked_until 15 menit)
        if ($user && $user->isLocked()) {
            $remainingMinutes = now()->diffInMinutes($user->locked_until, false) + 1;
            throw ValidationException::withMessages([
                'email' => "Your account is temporarily locked due to 5 consecutive failed login attempts. Please try again in {$remainingMinutes} minutes.",
            ]);
        }

        // 3. Periksa apakah pengguna ditemukan dan password valid
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            if ($user) {
                $user->increment('failed_attempts');
                if ($user->failed_attempts >= 5) {
                    $user->update([
                        'locked_until' => now()->addMinutes(15),
                    ]);
                }
            }

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        // 4. Periksa status keaktifan akun (is_active)
        if (! $user->is_active) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Your account is currently deactivated. Please contact the Data Protection Officer (DPO).',
            ]);
        }

        // 5. Reset counter gagal login & rate limiter saat berhasil
        RateLimiter::clear($throttleKey);
        $user->update([
            'failed_attempts' => 0,
            'locked_until' => null,
        ]);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Memproses keluar sistem (UC-02).
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
