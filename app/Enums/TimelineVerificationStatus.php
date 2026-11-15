<?php

namespace App\Enums;

enum TimelineVerificationStatus: string
{
    case VERIFIED = 'VERIFIED';
    case NEEDS_CONFIRMATION = 'NEEDS_CONFIRMATION';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::VERIFIED => 'Verified',
            self::NEEDS_CONFIRMATION => 'Needs Confirmation',
            self::REJECTED => 'Rejected',
        };
    }
}
