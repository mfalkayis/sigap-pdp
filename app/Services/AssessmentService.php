<?php

namespace App\Services;

use App\Enums\AssessmentMethod;
use App\Enums\HarmCategory;
use App\Models\Assessment;
use App\Models\Incident;

class AssessmentService
{
    /**
     * Definisi kategori data pribadi dan bobot risikonya (SRS 2.7.2).
     */
    public const DATA_CATEGORIES = [
        'NRIC_PASSPORT' => [
            'name' => 'National Identity (NRIC / Passport / Citizen ID)',
            'tier' => 'HIGH',
            'weight' => 0.85,
        ],
        'FINANCIAL' => [
            'name' => 'Financial Details (Bank Accounts, Credit Cards, PINs)',
            'tier' => 'HIGH',
            'weight' => 0.90,
        ],
        'CREDENTIALS' => [
            'name' => 'Authentication Credentials (Passwords, Secret Keys, Tokens)',
            'tier' => 'HIGH',
            'weight' => 0.85,
        ],
        'MEDICAL_HEALTH' => [
            'name' => 'Health & Medical Diagnostic Records',
            'tier' => 'HIGH',
            'weight' => 0.80,
        ],
        'CONTACT_PROFILE' => [
            'name' => 'Personal Contact Profile (Full Name + Physical Address / Phone)',
            'tier' => 'MEDIUM',
            'weight' => 0.55,
        ],
        'EMPLOYEE_HR' => [
            'name' => 'Human Resources & Payroll Data',
            'tier' => 'MEDIUM',
            'weight' => 0.50,
        ],
        'BASIC_METRICS' => [
            'name' => 'Basic Identifiers (Business Email, IP Logs, Device IDs)',
            'tier' => 'LOW',
            'weight' => 0.20,
        ],
    ];

    /**
     * Menjalankan evaluasi kepatuhan notifikasi dan penilaian bahaya signifikan (UC-06).
     */
    public function evaluate(Incident $incident, array $selectedCategoryKeys = []): Assessment
    {
        $affectedCount = $incident->confirmed_affected ?? 0;

        $hasHighRisk = false;
        $hasMediumRisk = false;
        $maxWeight = 0.15;
        $consideredCategories = [];

        foreach ($selectedCategoryKeys as $key) {
            if (isset(self::DATA_CATEGORIES[$key])) {
                $category = self::DATA_CATEGORIES[$key];
                $consideredCategories[] = $category['name'];

                if ($category['tier'] === 'HIGH') {
                    $hasHighRisk = true;
                } elseif ($category['tier'] === 'MEDIUM') {
                    $hasMediumRisk = true;
                }

                if ($category['weight'] > $maxWeight) {
                    $maxWeight = $category['weight'];
                }
            }
        }

        // Penentuan skor bahaya signifikan (SRS 2.7.2)
        if ($hasHighRisk) {
            // Aturan 2.7.2: Bila memuat data berisiko tinggi, skor tidak boleh < 0.70
            $harmScore = min(0.98, round(max(0.75, $maxWeight), 2));
            $harmCategory = HarmCategory::HIGH;
            $recommendedSignificantHarm = true;
        } elseif ($hasMediumRisk) {
            $harmScore = min(0.68, round(max(0.45, $maxWeight), 2));
            $harmCategory = HarmCategory::MEDIUM;
            $recommendedSignificantHarm = false;
        } else {
            $harmScore = min(0.35, round($maxWeight, 2));
            $harmCategory = HarmCategory::LOW;
            $recommendedSignificantHarm = false;
        }

        // Penentuan rekomendasi status kewajiban notifikasi (SRS 2.7.1 & 2.7.3)
        $is500ThresholdMet = $affectedCount >= 500;
        $isNotifiable = $is500ThresholdMet || $recommendedSignificantHarm;

        $notifiableStatus = $isNotifiable ? 'NOTIFIABLE' : 'NOT_NOTIFIABLE';

        // Penyusunan alasan evaluasi tertulis (NFR-17)
        $reasoning = $this->buildReasoning(
            $affectedCount,
            $is500ThresholdMet,
            $consideredCategories,
            $harmScore,
            $harmCategory,
            $recommendedSignificantHarm,
            $isNotifiable
        );

        return Assessment::create([
            'incident_id' => $incident->id,
            'individuals_affected' => $affectedCount,
            'method' => AssessmentMethod::RULE,
            'harm_score' => $harmScore,
            'harm_category' => $harmCategory,
            'ai_reasoning' => $reasoning,
            'data_considered' => $consideredCategories,
            'notifiable_status' => $notifiableStatus,
            'recommended_significant_harm' => $recommendedSignificantHarm,
            'final_significant_harm' => null,
            'decision' => null,
            'override_reason' => null,
            'decided_by' => null,
            'decided_at' => null,
        ]);
    }

    /**
     * Membentuk narasi pertimbangan hukum kepatuhan PDP secara terstruktur (NFR-17).
     */
    protected function buildReasoning(
        int $affectedCount,
        bool $is500ThresholdMet,
        array $categories,
        float $harmScore,
        HarmCategory $harmCategory,
        bool $significantHarm,
        bool $isNotifiable
    ): string {
        $categoryList = empty($categories) ? 'General unstructured metadata' : implode(', ', $categories);

        $justification = [];
        $justification[] = "1. Scale of Breach: {$affectedCount} confirmed data subjects.";
        if ($is500ThresholdMet) {
            $justification[] = "   -> Meets statutory 500+ individuals threshold per PDPA regulatory mandate.";
        } else {
            $justification[] = "   -> Under 500 individuals threshold; notification depends on significant harm assessment.";
        }

        $justification[] = "2. Risk of Significant Harm: Score {$harmScore} ({$harmCategory->label()}).";
        $justification[] = "   -> Evaluated categories: {$categoryList}.";
        if ($significantHarm) {
            $justification[] = "   -> Breach involves high-risk data categories likely causing severe distress, financial harm, or identity theft.";
        } else {
            $justification[] = "   -> Low to moderate potential harm to individual rights and freedoms.";
        }

        $conclusion = $isNotifiable
            ? "MANDATORY NOTIFICATION REQUIRED: Incident qualifies as notifiable under personal data protection guidelines."
            : "INTERNAL CONTAINMENT RECOMMENDED: Incident does not currently meet mandatory regulatory notification thresholds.";

        $justification[] = "3. Conclusion: {$conclusion}";

        return implode("\n", $justification);
    }
}
