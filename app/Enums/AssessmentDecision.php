<?php

namespace App\Enums;

enum AssessmentDecision: string
{
    case APPROVED = 'APPROVED';
    case OVERRIDDEN = 'OVERRIDDEN';

    public function label(): string
    {
        return match ($this) {
            self::APPROVED => 'Approved System Recommendation',
            self::OVERRIDDEN => 'Overridden by DPO',
        };
    }
}
