<?php

namespace App\Enums;

enum HarmCategory: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Low Risk',
            self::MEDIUM => 'Medium Risk',
            self::HIGH => 'High Risk',
        };
    }

    public function scoreRange(): string
    {
        return match ($this) {
            self::LOW => '0.00 - 0.39',
            self::MEDIUM => '0.40 - 0.69',
            self::HIGH => '0.70 - 1.00',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::LOW => 'Not recommended as significant harm. Internal containment sufficient.',
            self::MEDIUM => 'Requires careful DPO review. Borderline sensitive breach.',
            self::HIGH => 'Strongly recommended as significant harm. High risk to data subjects.',
        };
    }
}
