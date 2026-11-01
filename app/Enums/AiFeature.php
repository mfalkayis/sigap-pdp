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
            self::TIMELINE_EXTRACTION => 'Ekstraksi Linimasa Forensik',
            self::RISK_ASSESSMENT => 'Rekomendasi Penilaian Risiko',
            self::REPORT_DRAFTING => 'Penyusunan Draf Laporan Hukum',
        };
    }
}