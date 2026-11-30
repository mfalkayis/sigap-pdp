<?php

namespace App\Enums;

enum NotificationType: string
{
    case DEADLINE_48H = 'DEADLINE_48H';
    case DEADLINE_24H = 'DEADLINE_24H';
    case DEADLINE_6H = 'DEADLINE_6H';
    case DEADLINE_OVERDUE = 'DEADLINE_OVERDUE';
    case PREMIUM_7D = 'PREMIUM_7D';
    case PREMIUM_3D = 'PREMIUM_3D';
    case PREMIUM_1D = 'PREMIUM_1D';

    public function label(): string
    {
        return match ($this) {
            self::DEADLINE_48H => '48 Hours Remaining to PDPC Deadline',
            self::DEADLINE_24H => 'Urgent: 24 Hours Remaining to PDPC Deadline',
            self::DEADLINE_6H => 'Critical: 6 Hours Remaining to PDPC Deadline',
            self::DEADLINE_OVERDUE => 'OVERDUE: 72-Hour Regulatory Deadline Passed',
            self::PREMIUM_7D => 'Premium Plan Expires in 7 Days',
            self::PREMIUM_3D => 'Premium Plan Expires in 3 Days',
            self::PREMIUM_1D => 'Premium Plan Expires Tomorrow',
        };
    }

    public function severity(): string
    {
        return match ($this) {
            self::DEADLINE_OVERDUE, self::DEADLINE_6H => 'critical',
            self::DEADLINE_24H, self::PREMIUM_1D => 'warning',
            default => 'info',
        };
    }
}
