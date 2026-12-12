<?php

namespace App\Jobs;

use App\Contracts\AiServiceInterface;
use App\Enums\TimelineOrigin;
use App\Enums\TimelineVerificationStatus;
use App\Models\Evidence;
use App\Models\TimelineEntry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeEvidenceTimelineJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public int $backoff = 5;

    public function __construct(
        public int $evidenceId,
        public int $userId
    ) {}

    public function handle(AiServiceInterface $aiService): void
    {
        $evidence = Evidence::with('incident')->find($this->evidenceId);

        if (! $evidence || ! $evidence->incident) {
            return;
        }

        $aiEvents = $aiService->extractTimeline(
            $evidence->masked_content ?? '',
            $evidence->incident,
            $evidence
        );

        DB::transaction(function () use ($evidence, $aiEvents) {
            // Re-verify evidence still exists (user may have deleted it while AI was running)
            if (! Evidence::whereKey($evidence->id)->exists()) {
                return;
            }

            foreach ($aiEvents as $event) {
                TimelineEntry::create([
                    'incident_id' => $evidence->incident_id,
                    'evidence_id' => $evidence->id,
                    'event_time' => $event['event_time'],
                    'description' => $event['description'],
                    'source' => $event['source'] ?? $evidence->file_name,
                    'origin' => TimelineOrigin::AI,
                    'verification_status' => TimelineVerificationStatus::NEEDS_CONFIRMATION,
                    'updated_by' => $this->userId,
                ]);
            }

            $evidence->update(['ai_status' => 'COMPLETED']);
        });
    }

    public function failed(Throwable $exception): void
    {
        Log::error('AnalyzeEvidenceTimelineJob failed', [
            'evidence_id' => $this->evidenceId,
            'error' => $exception->getMessage(),
        ]);

        Evidence::whereKey($this->evidenceId)->update(['ai_status' => 'FAILED']);
    }
}
