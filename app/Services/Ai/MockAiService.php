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

class MockAiService implements AiServiceInterface
{
    /**
     * Mengekstrak tanggal nyata dan event dari teks log secara cerdas (UC-04 & UC-05).
     */
    public function extractTimeline(string $logContent, Incident $incident, ?Evidence $evidence = null): array
    {
        $startTime = microtime(true);
        $extractedEvents = [];

        // Pecah isi log baris per baris
        $lines = preg_split('/\r\n|\r|\n/', $logContent);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            $timestamp = null;
            $description = null;

            // 1. Pola ISO / SQL timestamp (contoh: 2026-10-28 02:14:10 atau 2026-10-28T02:14:10)
            if (preg_match('/(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/', $line, $matches)) {
                $timestamp = Carbon::parse($matches[1]);
                $description = trim(str_replace($matches[0], '', $line));
            }
            // 2. Pola Web Server Apache/Nginx (contoh: 28/Oct/2026:02:14:10)
            elseif (preg_match('/(\d{1,2}\/[A-Za-z]{3}\/\d{4}:\d{2}:\d{2}:\d{2})/', $line, $matches)) {
                $timestamp = Carbon::createFromFormat('d/M/Y:H:i:s', $matches[1]);
                $description = trim(str_replace($matches[0], '', $line));
            }
            // 3. Pola Syslog BSD (contoh: Oct 28 02:14:10)
            elseif (preg_match('/([A-Za-z]{3}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2})/', $line, $matches)) {
                $currentYear = now()->year;
                $timestamp = Carbon::parse("{$matches[1]} {$currentYear}");
                $description = trim(str_replace($matches[0], '', $line));
            }

            // Jika baris log memuat tanggal dan indikator aktivitas anomali / keamanan
            if ($timestamp) {
                // Bersihkan karakter kurung siku atau tanda pemisah log
                $cleanDesc = trim(preg_replace('/^[\[\]\-:\s]+|[\[\]\-:\s]+$/', '', $description ?? $line));
                if (!empty($cleanDesc)) {
                    $extractedEvents[] = [
                        'event_time' => $timestamp,
                        'description' => $cleanDesc,
                        'source' => $evidence ? "AI Log Extraction: {$evidence->file_name}" : "AI Extracted Event",
                    ];
                }
            }
        }

        // Fallback jika format teks log tidak memiliki timestamp eksplisit
        if (empty($extractedEvents)) {
            $baseTime = $incident->discovered_at ? Carbon::parse($incident->discovered_at) : now();
            $extractedEvents = [
                [
                    'event_time' => $baseTime->copy()->subHours(3),
                    'description' => 'Initial anomaly access pattern detected from ingress gateway.',
                    'source' => $evidence ? "AI Ingestion: {$evidence->file_name}" : 'Forensic Log Analysis',
                ],
                [
                    'event_time' => $baseTime->copy()->subHours(1),
                    'description' => 'Unauthorized bulk queries executed against target database.',
                    'source' => $evidence ? "AI Ingestion: {$evidence->file_name}" : 'Database Audit Artifact',
                ],
            ];
        }

        $latencyMs = (int) round((microtime(true) - $startTime) * 1000) + rand(80, 250);

        // Catat jejak audit pemanggilan AI ke database (NFR-16 & SDD 3.5.11)
        AiRequestLog::create([
            'incident_id' => $incident->id,
            'evidence_id' => $evidence?->id,
            'feature' => AiFeature::TIMELINE_EXTRACTION,
            'provider' => 'MOCK',
            'model' => 'mock-log-extractor-v1',
            'prompt_tokens' => (int) round(strlen($logContent) / 4),
            'completion_tokens' => count($extractedEvents) * 45,
            'total_tokens' => (int) round(strlen($logContent) / 4) + (count($extractedEvents) * 45),
            'latency_ms' => $latencyMs,
            'status' => AiRequestStatus::SUCCESS,
            'occurred_at' => now(),
        ]);

        return $extractedEvents;
    }

    /**
     * Rekomendasi skor risiko dan estimasi korban oleh AI (UC-05).
     */
    public function recommendRiskAssessment(Incident $incident): array
    {
        $startTime = microtime(true);

        $suggestedAffected = $incident->estimated_affected ?? 500;
        $suggestedHarmScore = $suggestedAffected >= 500 ? 0.85 : 0.45;
        $reasoning = "AI Analysis: Incident on {$incident->affected_system} indicates potential data extraction impacting approximately {$suggestedAffected} individuals. High regulatory notification priority.";

        AiRequestLog::create([
            'incident_id' => $incident->id,
            'feature' => AiFeature::RISK_ASSESSMENT,
            'provider' => 'MOCK',
            'model' => 'mock-risk-analyzer-v1',
            'prompt_tokens' => 120,
            'completion_tokens' => 85,
            'total_tokens' => 205,
            'latency_ms' => (int) round((microtime(true) - $startTime) * 1000) + 120,
            'status' => AiRequestStatus::SUCCESS,
            'occurred_at' => now(),
        ]);

        return [
            'suggested_affected' => $suggestedAffected,
            'suggested_harm_score' => $suggestedHarmScore,
            'reasoning' => $reasoning,
        ];
    }

    /**
     * Generator draf narasi hukum (UC-07, UC-08, UC-09).
     */
    public function generateReportNarration(Incident $incident, ReportType $type): string
    {
        $startTime = microtime(true);

        $content = "# AI-DRAFTED {$type->label()}\n\n"
            . "## 1. Executive Context\n"
            . "This AI-assisted compliance narrative has been synthesized for **{$incident->code}** ({$incident->title}) affecting **{$incident->affected_system}**.\n\n"
            . "## 2. Forensic Summary & Remediation\n"
            . "{$incident->description}\n\n"
            . "All forensic artifacts were sanitized prior to AI synthesis in compliance with organizational privacy controls.";

        AiRequestLog::create([
            'incident_id' => $incident->id,
            'feature' => AiFeature::REPORT_DRAFTING,
            'provider' => 'MOCK',
            'model' => 'mock-report-drafter-v1',
            'prompt_tokens' => 180,
            'completion_tokens' => 120,
            'total_tokens' => 300,
            'latency_ms' => (int) round((microtime(true) - $startTime) * 1000) + 95,
            'status' => AiRequestStatus::SUCCESS,
            'occurred_at' => now(),
        ]);

        return $content;
    }
}