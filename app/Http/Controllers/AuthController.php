<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

        $user = User::where('email', $credentials['email'])->first();

        // 1. Periksa apakah akun sedang terkunci (locked_until 15 menit)
        if ($user && $user->isLocked()) {
            $remainingMinutes = now()->diffInMinutes($user->locked_until, false) + 1;
            throw ValidationException::withMessages([
                'email' => "Akun Anda terkunci sementara karena 5x gagal login berturut-turut. Coba lagi dalam {$remainingMinutes} menit.",
            ]);
        }

        // 2. Periksa apakah pengguna ditemukan dan password valid
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            if ($user) {
                $user->increment('failed_attempts');
                if ($user->failed_attempts >= 5) {
                    $user->update([
                        'locked_until' => now()->addMinutes(15),
                    ]);
                }
            }

            throw ValidationException::withMessages([
                'email' => 'Kombinasi email atau kata sandi tidak sesuai.',
            ]);
        }

        // 3. Periksa status keaktifan akun (is_active)
        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Data Protection Officer (DPO).',
            ]);
        }

        // 4. Reset counter gagal login saat berhasil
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
