<?php

namespace App\Http\Controllers;

use App\Enums\SubscriptionPlan;
use App\Enums\UserRole;
use App\Mail\VerifyEmailCodeMail;
use App\Models\Organization;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AuthController extends Controller
{
    /**
     * Menampilkan form login.
     */
    public function showLoginForm(): InertiaResponse
    {
        return Inertia::render('Auth/Login', [
            'googleEnabled' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
        ]);
    }

    /**
     * Menampilkan form registrasi akun DPO baru.
     */
    public function showRegisterForm(): InertiaResponse
    {
        return Inertia::render('Auth/Register', [
            'googleEnabled' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
        ]);
    }

    /**
     * Memproses pendaftaran akun DPO baru menggunakan email asli & membuat Organization terisolasi.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'website' => ['nullable', 'max:0'],
            'name' => ['required', 'string', 'max:150'],
            'organization_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'website.max' => 'Automated submission rejected.',
            'email.unique' => 'This email is already registered.',
        ]);

        $orgName = trim((string) ($validated['organization_name'] ?? ''));
        if ($orgName === '') {
            $orgName = "{$validated['name']}'s Workspace";
        }

        $user = DB::transaction(function () use ($validated, $orgName) {
            $organization = Organization::create([
                'name' => $orgName,
            ]);

            $createdUser = User::create([
                'organization_id' => $organization->id,
                'name' => $validated['name'],
                'email' => Str::lower($validated['email']),
                'email_verified_at' => null,
                'password' => $validated['password'],
                'role' => UserRole::DPO,
                'is_active' => true,
            ]);

            Subscription::create([
                'organization_id' => $organization->id,
                'user_id' => $createdUser->id,
                'plan' => SubscriptionPlan::FREE,
            ]);

            AuditLogger::record(
                action: 'user_registered',
                entityType: 'User',
                entityId: $createdUser->id,
                detail: [
                    'email' => $createdUser->email,
                    'role' => $createdUser->role->value,
                    'organization' => $organization->name,
                ],
                actorId: $createdUser->id,
                organizationId: $organization->id
            );

            return $createdUser;
        });

        $this->issueAndSendVerificationEmail($user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')
            ->with('success', "Verification code and link have been sent to {$user->email}. Please verify your email to continue.");
    }

    /**
     * Menampilkan halaman verifikasi email (kode 6 digit atau link).
     */
    public function showVerifyEmail(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/VerifyEmail', [
            'email' => $user->email,
        ]);
    }

    /**
     * Memverifikasi email menggunakan kode 6 digit yang dikirim ke inbox.
     */
    public function verifyEmailCode(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if (
            ! $user->email_verification_code
            || ! $user->email_verification_expires_at
            || $user->email_verification_expires_at->isPast()
        ) {
            throw ValidationException::withMessages([
                'code' => 'Verification code has expired. Please request a new code.',
            ]);
        }

        if (! Hash::check($validated['code'], $user->email_verification_code)) {
            throw ValidationException::withMessages([
                'code' => 'Invalid verification code. Please check your email and try again.',
            ]);
        }

        $user->update([
            'email_verified_at' => now(),
            'email_verification_code' => null,
            'email_verification_expires_at' => null,
        ]);

        AuditLogger::record(
            action: 'email_verified',
            entityType: 'User',
            entityId: $user->id,
            detail: ['method' => 'code', 'email' => $user->email],
            actorId: $user->id,
            organizationId: $user->organization_id
        );

        return redirect()->route('dashboard')
            ->with('success', "Email verified. Welcome to SiGAP-PDP, {$user->name}!");
    }

    /**
     * Memverifikasi email melalui signed URL sekali klik dari email.
     */
    public function verifyEmailLink(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->email), $hash)) {
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->update([
                'email_verified_at' => now(),
                'email_verification_code' => null,
                'email_verification_expires_at' => null,
            ]);

            AuditLogger::record(
                action: 'email_verified',
                entityType: 'User',
                entityId: $user->id,
                detail: ['method' => 'link', 'email' => $user->email],
                actorId: $user->id,
                organizationId: $user->organization_id
            );
        }

        if (Auth::check() && Auth::id() === $user->id) {
            return redirect()->route('dashboard')
                ->with('success', "Email verified. Welcome to SiGAP-PDP, {$user->name}!");
        }

        return redirect()->route('login')
            ->with('success', 'Email verified successfully. Please sign in to continue.');
    }

    /**
     * Mengirim ulang kode & link verifikasi email.
     */
    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $this->issueAndSendVerificationEmail($user);

        return redirect()->route('verification.notice')
            ->with('success', "A fresh verification code and link have been sent to {$user->email}.");
    }

    /**
     * Membuat kode 6 digit baru, menyimpan hash-nya, dan mengirim VerifyEmailCodeMail.
     */
    protected function issueAndSendVerificationEmail(User $user): void
    {
        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'email_verification_code' => Hash::make($plainCode),
            'email_verification_expires_at' => now()->addMinutes(15),
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify.link',
            now()->addMinutes(15),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        try {
            Mail::to($user->email)->send(new VerifyEmailCodeMail($user, $plainCode, $verificationUrl));
        } catch (\Throwable $e) {
            Log::warning("Failed sending verification email to {$user->email}: {$e->getMessage()}");
        }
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

    /**
     * Menampilkan formulir lupa kata sandi mandiri (Forgot Password).
     */
    public function showForgotPasswordForm(): InertiaResponse
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Mengirimkan tautan reset kata sandi ke email pengguna.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'We have emailed your password reset link.');
        }

        throw ValidationException::withMessages([
            'email' => __($status),
        ]);
    }

    /**
     * Menampilkan formulir pengaturan kata sandi baru dari tautan reset.
     */
    public function showResetPasswordForm(Request $request, string $token): InertiaResponse
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Memproses pembaruan kata sandi baru melalui token reset yang valid.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ])->save();

                AuditLogger::record(
                    action: 'password_reset_self',
                    entityType: 'User',
                    entityId: $user->id,
                    detail: ['email' => $user->email],
                    actorId: $user->id,
                    organizationId: $user->organization_id
                );
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', 'Your password has been reset. Please sign in with your new password.');
        }

        throw ValidationException::withMessages([
            'email' => __($status),
        ]);
    }
}
