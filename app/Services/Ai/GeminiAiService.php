<?php

namespace App\Services\Ai;

use App\Contracts\AiServiceInterface;
use App\Enums\AiFeature;
use App\Enums\AiRequestStatus;
use App\Enums\ReportType;
use App\Models\AiRequestLog;
use App\Models\Evidence;
use App\Models\Incident;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiAiService implements AiServiceInterface
{
    public function __construct(
        protected MockAiService $mockService
    ) {}

    public function extractTimeline(string $logContent, Incident $incident, ?Evidence $evidence = null): array
    {
        $apiKey = config('ai.gemini.api_key');
        if (empty($apiKey)) {
            // Fallback transparan ke Mock jika API key belum diisi
            return $this->mockService->extractTimeline($logContent, $incident, $evidence);
        }

        $startTime = microtime(true);
        $model = config('ai.gemini.model', 'gemini-1.5-flash');
        $endpoint = config('ai.gemini.endpoint') . "/{$model}:generateContent?key={$apiKey}";
        $timeout = config('ai.timeout', 45);

        $prompt = <<<PROMPT
You are a Digital Forensics & Data Privacy incident response assistant.
Analyze the following sanitized security log file.
Extract all distinct security events and incidents with their EXACT real timestamp mentioned in the log text.
Do NOT use current date unless specified in the log.

Return STRICT JSON ARRAY format only:
[
  {
    "event_time": "YYYY-MM-DD HH:MM:SS",
    "description": "Short factual summary of what occurred",
    "source": "Log artifact or system name"
  }
]

Log Content:
{$logContent}
PROMPT;

        try {
            $response = Http::timeout($timeout)->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'response_mime_type' => 'application/json',
                    'temperature' => 0.1,
                ]
            ]);

            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

            if ($response->successful()) {
                $data = $response->json();
                $rawJson = $data['candidates'][0]['content']['parts'][0]['text'] ?? '[]';
                $parsedEvents = json_decode($rawJson, true) ?: [];

                $formattedEvents = [];
                foreach ($parsedEvents as $item) {
                    if (!empty($item['event_time']) && !empty($item['description'])) {
                        $formattedEvents[] = [
                            'event_time' => Carbon::parse($item['event_time']),
                            'description' => $item['description'],
                            'source' => $item['source'] ?? ($evidence ? "AI: {$evidence->file_name}" : "AI Extracted"),
                        ];
                    }
                }

                // Catat log AI ke database (NFR-16)
                AiRequestLog::create([
                    'incident_id' => $incident->id,
                    'evidence_id' => $evidence?->id,
                    'feature' => AiFeature::TIMELINE_EXTRACTION,
                    'provider' => 'GEMINI',
                    'model' => $model,
                    'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? null,
                    'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? null,
                    'total_tokens' => $data['usageMetadata']['totalTokenCount'] ?? null,
                    'latency_ms' => $latencyMs,
                    'status' => AiRequestStatus::SUCCESS,
                    'occurred_at' => now(),
                ]);

                return !empty($formattedEvents) ? $formattedEvents : $this->mockService->extractTimeline($logContent, $incident, $evidence);
            }

            // Jika API gagal / error HTTP
            AiRequestLog::create([
                'incident_id' => $incident->id,
                'evidence_id' => $evidence?->id,
                'feature' => AiFeature::TIMELINE_EXTRACTION,
                'provider' => 'GEMINI',
                'model' => $model,
                'latency_ms' => $latencyMs,
                'status' => AiRequestStatus::FAILED,
                'error_message' => "HTTP {$response->status()}: " . substr($response->body(), 0, 500),
                'occurred_at' => now(),
            ]);

            return $this->mockService->extractTimeline($logContent, $incident, $evidence);
        } catch (\Exception $e) {
            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
            $isTimeout = str_contains(strtolower($e->getMessage()), 'timeout') || $latencyMs >= ($timeout * 1000);

            AiRequestLog::create([
                'incident_id' => $incident->id,
                'evidence_id' => $evidence?->id,
                'feature' => AiFeature::TIMELINE_EXTRACTION,
                'provider' => 'GEMINI',
                'model' => $model,
                'latency_ms' => $latencyMs,
                'status' => $isTimeout ? AiRequestStatus::TIMEOUT : AiRequestStatus::FAILED,
                'error_message' => substr($e->getMessage(), 0, 500),
                'occurred_at' => now(),
            ]);

            Log::warning("Gemini AI API Call failed, falling back to mock: {$e->getMessage()}");
            return $this->mockService->extractTimeline($logContent, $incident, $evidence);
        }
    }

    public function recommendRiskAssessment(Incident $incident): array
    {
        return $this->mockService->recommendRiskAssessment($incident);
    }

    public function generateReportNarration(Incident $incident, ReportType $type): string
    {
        return $this->mockService->generateReportNarration($incident, $type);
    }
}