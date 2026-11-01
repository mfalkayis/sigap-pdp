<?php

namespace App\Contracts;

use App\Enums\ReportType;
use App\Models\Evidence;
use App\Models\Incident;

interface AiServiceInterface
{
    /**
     * Mengekstrak peristiwa keamanan dan timestamp riil dari isi berkas log (UC-04 & UC-05).
     *
     * @param string $logContent Teks berkas log yang sudah disanitasi (PII-masked)
     * @param Incident $incident Model insiden terkait
     * @param Evidence|null $evidence Berkas bukti sumber
     * @return array Array berisi entri timeline: [['event_time' => Carbon, 'description' => string, 'source' => string]]
     */
    public function extractTimeline(string $logContent, Incident $incident, ?Evidence $evidence = null): array;

    /**
     * Memberikan rekomendasi estimasi korban dan skor bahaya (Harm Score) ke DPO (UC-05).
     */
    public function recommendRiskAssessment(Incident $incident): array;

    /**
     * Menyusun draf narasi hukum formal berbahasa Inggris untuk laporan (UC-07, UC-08, UC-09).
     */
    public function generateReportNarration(Incident $incident, ReportType $type): string;
}