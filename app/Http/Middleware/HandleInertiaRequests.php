<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value,
                    'role_label' => $user->role?->label(),
                    'is_dpo' => $user->isDpo(),
                    'is_it_staff' => $user->isItStaff(),
                    'is_management' => $user->isManagement(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'notifications' => fn () => $user ? $this->resolveUserNotifications($user->id) : ['unread_count' => 0, 'items' => []],
            'subscription' => fn () => $user ? $this->resolveSubscriptionSummary($user) : null,
        ];
    }

    /**
     * Cache ringkasan langganan & kuota selama 30 detik per organisasi untuk memangkas query berulang di setiap navigasi.
     */
    protected function resolveSubscriptionSummary(\App\Models\User $user): array
    {
        if (app()->runningUnitTests() || ! $user->organization_id) {
            return app(\App\Services\SubscriptionService::class)->usageSummary($user);
        }

        return Cache::remember(
            "sigap:usage:org:{$user->organization_id}",
            30,
            fn () => app(\App\Services\SubscriptionService::class)->usageSummary($user)
        );
    }

    /**
     * Mengambil daftar peringatan tenggat & langganan milik pengguna dengan cache 30 detik (UC-19 & UC-26).
     */
    protected function resolveUserNotifications(int $userId): array
    {
        $resolver = function () use ($userId) {
            $unreadCount = \App\Models\SystemNotification::where('user_id', $userId)
                ->whereNull('read_at')
                ->count();

            $items = \App\Models\SystemNotification::with('incident:id,code,title')
                ->where('user_id', $userId)
                ->orderByRaw('read_at IS NULL DESC')
                ->orderBy('sent_at', 'desc')
                ->limit(8)
                ->get()
                ->map(fn (\App\Models\SystemNotification $n) => [
                    'id' => $n->id,
                    'type' => $n->type->value,
                    'label' => $n->type->label(),
                    'severity' => $n->type->severity(),
                    'incident_id' => $n->incident_id,
                    'incident_code' => $n->incident?->code,
                    'incident_title' => $n->incident?->title,
                    'sent_at' => $n->sent_at?->toISOString(),
                    'read_at' => $n->read_at?->toISOString(),
                ]);

            return [
                'unread_count' => $unreadCount,
                'items' => $items,
            ];
        };

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        return Cache::remember("sigap:notif:u:{$userId}", 30, $resolver);
    }
}
