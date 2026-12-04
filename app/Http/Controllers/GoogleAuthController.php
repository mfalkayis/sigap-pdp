<?php

namespace App\Http\Controllers;

use App\Enums\SubscriptionPlan;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Mengarahkan pengguna ke halaman pemilihan akun Google (OAuth 2.0).
     */
    public function redirect(Request $request): RedirectResponse
    {
        $clientId = (string) config('services.google.client_id');
        $redirectUri = (string) config('services.google.redirect');

        if ($clientId === '' || (string) config('services.google.client_secret') === '') {
            return redirect()->route('login')
                ->with('error', 'Google Sign-In is not configured yet. Please set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.');
        }

        $state = Str::random(40);
        $intent = $request->query('intent') === 'register' ? 'register' : 'login';
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_intent', $intent);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);

        return redirect()->away("https://accounts.google.com/o/oauth2/v2/auth?{$query}");
    }

    /**
     * Menerima callback dari Google OAuth 2.0, login jika akun sudah ada atau buat Organization & DPO baru.
     */
    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $intent = (string) $request->session()->pull('google_oauth_intent', 'login');
        $incomingState = (string) $request->query('state', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $incomingState)) {
            return redirect()->route('login')
                ->with('error', 'Google authentication session expired. Please try again.');
        }

        if ($request->filled('error')) {
            return redirect()->route('login')
                ->with('error', 'Google Sign-In was cancelled.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('login')
                ->with('error', 'Invalid authorization response from Google.');
        }

        try {
            $tokenRes = Http::asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'redirect_uri' => config('services.google.redirect'),
                    'grant_type' => 'authorization_code',
                ]);

            if (! $tokenRes->successful() || ! $tokenRes->json('access_token')) {
                Log::warning('Google OAuth token exchange failed', ['status' => $tokenRes->status()]);
                return redirect()->route('login')
                    ->with('error', 'Could not complete Google Sign-In. Please try again.');
            }

            $profileRes = Http::withToken((string) $tokenRes->json('access_token'))
                ->timeout(10)
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if (! $profileRes->successful() || ! $profileRes->json('email')) {
                return redirect()->route('login')
                    ->with('error', 'Could not retrieve your Google account profile.');
            }

            if ($profileRes->json('email_verified') !== true) {
                return redirect()->route('login')
                    ->with('error', 'Your Google account email is not verified. Please verify it with Google first.');
            }

            $googleId = (string) ($profileRes->json('sub') ?? '');
            $email = Str::lower((string) $profileRes->json('email'));
            $name = (string) ($profileRes->json('name') ?: Str::before($email, '@'));
        } catch (\Throwable $e) {
            Log::warning("Google OAuth exception: {$e->getMessage()}");
            return redirect()->route('login')
                ->with('error', 'Google authentication service is temporarily unavailable.');
        }

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if ($intent === 'register') {
                return redirect()->route('login')
                    ->with('error', "An account for {$email} is already registered. Please sign in instead.");
            }

            if (! $user->is_active) {
                return redirect()->route('login')
                    ->with('error', 'Your account is currently deactivated. Please contact your Data Protection Officer (DPO).');
            }

            if ($user->isLocked()) {
                return redirect()->route('login')
                    ->with('error', 'Your account is temporarily locked. Please try again later.');
            }

            $wasUnverified = $user->email_verified_at === null;
            $updateData = [
                'google_id' => $googleId ?: $user->google_id,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'email_verification_code' => null,
                'email_verification_expires_at' => null,
                'failed_attempts' => 0,
                'locked_until' => null,
            ];

            // Mitigasi Pre-Account Takeover: hanguskan password lama jika akun sebelumnya belum pernah diverifikasi
            if ($wasUnverified) {
                $updateData['password'] = Str::random(32);
            }

            $user->update($updateData);

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        // Mode Sign In ketat: tolak akun Google yang belum pernah terdaftar
        if ($intent !== 'register') {
            return redirect()->route('login')
                ->with('error', "No account found for {$email}. Please register first on the Create Account page.");
        }

        // Akun baru -> buat Organization terisolasi + DPO baru yang langsung terverifikasi
        $user = DB::transaction(function () use ($name, $email, $googleId) {
            $organization = Organization::create([
                'name' => "{$name}'s Workspace",
            ]);

            $createdUser = User::create([
                'organization_id' => $organization->id,
                'name' => $name,
                'email' => $email,
                'google_id' => $googleId ?: null,
                'email_verified_at' => now(),
                'password' => Str::random(32),
                'role' => UserRole::DPO,
                'is_active' => true,
            ]);

            Subscription::create([
                'organization_id' => $organization->id,
                'user_id' => $createdUser->id,
                'plan' => SubscriptionPlan::FREE,
            ]);

            AuditLogger::record(
                action: 'user_registered_google',
                entityType: 'User',
                entityId: $createdUser->id,
                detail: ['email' => $createdUser->email, 'organization' => $organization->name],
                actorId: $createdUser->id,
                organizationId: $organization->id
            );

            return $createdUser;
        });

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', "Welcome to SiGAP-PDP, {$user->name}. Your isolated DPO workspace is ready.");
    }
}
