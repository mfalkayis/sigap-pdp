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
        $apiKey = config('ai.gemini.api_key');
        if (empty($apiKey)) {
            return $this->mockService->generateReportNarration($incident, $type);
        }

        $incident->loadMissing(['organization', 'latestAssessment', 'timelineEntries', 'evidences', 'creator']);

        $startTime = microtime(true);
        $model = config('ai.gemini.model', 'gemini-1.5-flash');
        $endpoint = config('ai.gemini.endpoint') . "/{$model}:generateContent?key={$apiKey}";
        $timeout = config('ai.timeout', 45);

        $assessment = $incident->latestAssessment;
        $orgName = $incident->organization?->name ?? 'Data Controller Organization';
        $dpoEmail = $incident->creator?->email ?? 'privacy@organization.com';
        $orgWebsite = $incident->organization?->website ?: 'Available upon request';
        $affectedCount = $incident->confirmed_affected ?? $incident->estimated_affected ?? 'Under investigation';
        $categories = $assessment?->data_considered ? implode(', ', $assessment->data_considered) : 'Under investigation';
        $harmScore = $assessment?->harm_score ?? 'Pending';
        $harmCategory = $assessment?->harm_category?->label() ?? 'Pending';

        $timelineLines = [];
        foreach ($incident->timelineEntries as $entry) {
            if ($entry->verification_status === \App\Enums\TimelineVerificationStatus::REJECTED) {
                continue;
            }
            $ts = $entry->event_time ? $entry->event_time->format('Y-m-d H:i T') : 'Unknown';
            $timelineLines[] = "- [{$ts}] {$entry->description} (Source: {$entry->source})";
        }
        $timelineText = ! empty($timelineLines) ? implode("\n", $timelineLines) : '- Initial breach discovery recorded.';

        $evidenceLines = [];
        foreach ($incident->evidences as $ev) {
            $excerpt = $ev->masked_content ? substr($ev->masked_content, 0, 500) : 'Archived artifact';
            $evidenceLines[] = "- {$ev->file_name}: {$excerpt}";
        }
        $evidenceText = ! empty($evidenceLines) ? implode("\n", $evidenceLines) : '- No external artifacts attached.';

        $typeInstruction = match ($type) {
            ReportType::PDPC => <<<INST
Write a formal **Statutory Personal Data Breach Notification Report** addressed to the Personal Data Protection Commission (PDPC) / Supervisory Authority under PDPA Section 26D (72-hour mandate) and equivalent data protection law.
Include clear numbered Markdown sections:
1. Executive Overview & Incident Identification
2. Nature, Cause, and Technical Description of the Breach
3. Personal Data Impact & Harm Assessment
4. Verified Chronology of Events
5. Technical Containment & Remediation Actions
6. Preventive Safeguards & Governance Commitment
INST,
            ReportType::INDIVIDUAL => <<<INST
Write a formal, transparent, and empathetic **Data Security Incident Notification Letter** to affected individuals (aligned with PDPC Singapore, UK ICO, and OAIC best practices).
Include clear Markdown sections:
- Salutation (Dear Valued Customer / User,)
- 1. What Happened
- 2. What Personal Information Was Involved
- 3. What We Are Doing to Protect Your Data
- 4. Recommended Steps You Can Take
- 5. How to Contact Our Data Protection Office (Email: {$dpoEmail}, Website: {$orgWebsite})
INST,
            ReportType::EXECUTIVE => <<<INST
Write a concise, board-ready **Executive Compliance & Risk Briefing** for the Board of Directors and Senior Leadership.
Include clear Markdown sections:
1. Executive Situation Summary
2. Business, Legal & Regulatory Exposure (72-Hour Mandate)
3. Verified Incident Chronology Highlights
4. Containment Status & Operational Impact
5. Recommended Board Decisions & 30-Day Action Plan
INST,
        };

        $prompt = <<<PROMPT
You are a Senior Data Protection Officer (DPO) & Cybersecurity Legal Counsel drafting an official corporate compliance document in **100% formal English** (strictly Markdown format, no code fences, no placeholders like [Insert ...]).
Never fabricate personal data or unverified facts; rely strictly on the sanitized incident record below.

{$typeInstruction}

---
SANITIZED INCIDENT RECORD:
- Organization: {$orgName}
- Incident Code: {$incident->code}
- Title: {$incident->title}
- Discovered At: {$incident->discovered_at?->format('Y-m-d H:i T')}
- Affected System: {$incident->affected_system}
- Description: {$incident->description}
- Confirmed/Estimated Affected Individuals: {$affectedCount}
- Compromised Data Categories: {$categories}
- Assessed Harm Score: {$harmScore} ({$harmCategory})
- Statutory Deadline: {$incident->deadline_at?->format('Y-m-d H:i T')}

VERIFIED CHRONOLOGY:
{$timelineText}

SANITIZED EVIDENCE EXCERPTS (PII-MASKED):
{$evidenceText}
PROMPT;

        try {
            $response = Http::timeout($timeout)->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.25,
                ],
            ]);

            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

            if ($response->successful()) {
                $data = $response->json();
                $generatedText = trim((string) ($data['candidates'][0]['content']['parts'][0]['text'] ?? ''));

                AiRequestLog::create([
                    'incident_id' => $incident->id,
                    'feature' => AiFeature::REPORT_DRAFTING,
                    'provider' => 'GEMINI',
                    'model' => $model,
                    'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? null,
                    'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? null,
                    'total_tokens' => $data['usageMetadata']['totalTokenCount'] ?? null,
                    'latency_ms' => $latencyMs,
                    'status' => AiRequestStatus::SUCCESS,
                    'occurred_at' => now(),
                ]);

                return $generatedText;
            }

            AiRequestLog::create([
                'incident_id' => $incident->id,
                'feature' => AiFeature::REPORT_DRAFTING,
                'provider' => 'GEMINI',
                'model' => $model,
                'latency_ms' => $latencyMs,
                'status' => AiRequestStatus::FAILED,
                'error_message' => "HTTP {$response->status()}: " . substr($response->body(), 0, 500),
                'occurred_at' => now(),
            ]);

            return '';
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
            $isTimeout = str_contains(strtolower($e->getMessage()), 'timeout') || $latencyMs >= ($timeout * 1000);

            AiRequestLog::create([
                'incident_id' => $incident->id,
                'feature' => AiFeature::REPORT_DRAFTING,
                'provider' => 'GEMINI',
                'model' => $model,
                'latency_ms' => $latencyMs,
                'status' => $isTimeout ? AiRequestStatus::TIMEOUT : AiRequestStatus::FAILED,
                'error_message' => substr($e->getMessage(), 0, 500),
                'occurred_at' => now(),
            ]);

            Log::warning("Gemini AI report drafting failed, falling back to template: {$e->getMessage()}");

            return '';
        }
    }
}