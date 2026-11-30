<?php

namespace App\Console\Commands;

use App\Enums\IncidentStatus;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\Incident;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckDeadlinesCommand extends Command
{
    protected $signature = 'sigap:check-deadlines';

    protected $description = 'Check active Notifiable incidents and dispatch 48h, 24h, 6h, and overdue alerts to active DPOs (UC-19)';

    public function handle(): int
    {
        $activeDpos = User::where('role', UserRole::DPO)
            ->where('is_active', true)
            ->get();

        if ($activeDpos->isEmpty()) {
            return self::SUCCESS;
        }

        // Preconditions UC-19: Insiden berstatus Notifiable dan belum Completed
        $incidents = Incident::where('status', IncidentStatus::NOTIFIABLE)
            ->whereNotNull('deadline_at')
            ->whereNull('completed_at')
            ->whereNull('archived_at')
            ->get();

        $dispatched = 0;

        foreach ($incidents as $incident) {
            $minutesRemaining = now()->diffInMinutes($incident->deadline_at, false);

            $thresholdType = match (true) {
                $minutesRemaining < 0 => NotificationType::DEADLINE_OVERDUE,
                $minutesRemaining <= 6 * 60 => NotificationType::DEADLINE_6H,
                $minutesRemaining <= 24 * 60 => NotificationType::DEADLINE_24H,
                $minutesRemaining <= 48 * 60 => NotificationType::DEADLINE_48H,
                default => null,
            };

            if (! $thresholdType) {
                continue;
            }

            foreach ($activeDpos as $dpo) {
                // Kombinasi unik (user_id, incident_id, type) mencegah pengiriman ganda (SRS UC-19)
                $notification = SystemNotification::firstOrCreate(
                    [
                        'user_id' => $dpo->id,
                        'incident_id' => $incident->id,
                        'type' => $thresholdType,
                    ],
                    [
                        'sent_at' => now(),
                    ]
                );

                if ($notification->wasRecentlyCreated) {
                    $dispatched++;
                    $this->sendEmailWithFallback($dpo, $incident, $thresholdType);
                }
            }
        }

        $this->info("Checked {$incidents->count()} notifiable incidents. Dispatched {$dispatched} new alert(s).");

        return self::SUCCESS;
    }

    /**
     * Exception Condition UC-19: Jika email gagal, peringatan in-app tetap tampil (mencoba ulang maks 3x).
     */
    protected function sendEmailWithFallback(User $dpo, Incident $incident, NotificationType $type): void
    {
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                Mail::raw(
                    "[SiGAP-PDP Alert] {$type->label()} for Incident {$incident->code} ({$incident->title}). Deadline: {$incident->deadline_at?->toDateTimeString()}",
                    function ($message) use ($dpo, $incident, $type) {
                        $message->to($dpo->email)
                            ->subject("[SiGAP-PDP] {$type->label()} - {$incident->code}");
                    }
                );
                return;
            } catch (\Throwable $e) {
                Log::warning("UC-19 email attempt {$attempt}/3 failed for {$dpo->email}: {$e->getMessage()}");
            }
        }
    }
}
