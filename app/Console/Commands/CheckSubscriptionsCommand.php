<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Enums\SubscriptionPlan;
use App\Enums\UserRole;
use App\Mail\SubscriptionReminderMail;
use App\Models\Subscription;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckSubscriptionsCommand extends Command
{
    protected $signature = 'sigap:check-subscriptions';

    protected $description = 'Send 7d, 3d, and 1d Premium expiry reminders and revert expired subscriptions to Free per organization (UC-26)';

    public function handle(): int
    {
        $activeDposByOrg = User::where('role', UserRole::DPO)
            ->where('is_active', true)
            ->get()
            ->groupBy('organization_id');

        $subscriptions = Subscription::where('plan', SubscriptionPlan::PREMIUM)
            ->whereNotNull('ends_at')
            ->get();

        foreach ($subscriptions as $sub) {
            if ($sub->ends_at->isPast()) {
                $sub->update(['plan' => SubscriptionPlan::FREE]);

                AuditLogger::record(
                    action: 'subscription_expired',
                    entityType: 'Subscription',
                    entityId: $sub->id,
                    detail: ['reverted_to' => 'FREE', 'expired_at' => $sub->ends_at->toISOString()],
                    actorId: $sub->user_id,
                    organizationId: $sub->organization_id
                );

                continue;
            }

            $hoursLeft = now()->diffInHours($sub->ends_at, false);

            $reminderType = match (true) {
                $hoursLeft <= 24 => NotificationType::PREMIUM_1D,
                $hoursLeft <= 72 => NotificationType::PREMIUM_3D,
                $hoursLeft <= 168 => NotificationType::PREMIUM_7D,
                default => null,
            };

            if (! $reminderType) {
                continue;
            }

            $orgDpos = $activeDposByOrg->get($sub->organization_id, collect());

            foreach ($orgDpos as $dpo) {
                // Jika diperpanjang di masa depan, hapus pengingat lama yang sudah lewat agar mengikuti ends_at baru (UC-26)
                $existing = SystemNotification::where('user_id', $dpo->id)
                    ->whereNull('incident_id')
                    ->where('type', $reminderType)
                    ->first();

                if ($existing && $sub->started_at && $existing->sent_at->lt($sub->started_at)) {
                    $existing->delete();
                    $existing = null;
                }

                if (! $existing) {
                    SystemNotification::create([
                        'user_id' => $dpo->id,
                        'incident_id' => null,
                        'type' => $reminderType,
                        'sent_at' => now(),
                    ]);

                    $this->sendEmailWithRetry($dpo, $reminderType, $sub);
                }
            }
        }

        return self::SUCCESS;
    }

    protected function sendEmailWithRetry(User $dpo, NotificationType $type, Subscription $sub): void
    {
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                Mail::to($dpo->email)->send(new SubscriptionReminderMail($dpo, $type, $sub));
                return;
            } catch (\Throwable $e) {
                Log::warning("UC-26 email attempt {$attempt}/3 failed for {$dpo->email}: {$e->getMessage()}");
            }
        }
    }
}
