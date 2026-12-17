<?php

namespace App\Enums;

enum AiFeature: string
{
    case TIMELINE_EXTRACTION = 'TIMELINE_EXTRACTION';
    case RISK_ASSESSMENT = 'RISK_ASSESSMENT';
    case REPORT_DRAFTING = 'REPORT_DRAFTING';

    public function label(): string
    {
        return match ($this) {
            self::TIMELINE_EXTRACTION => 'Forensic Timeline Extraction',
            self::RISK_ASSESSMENT => 'Risk Assessment Recommendation',
            self::REPORT_DRAFTING => 'Compliance Report Drafting',
        };
    }
}