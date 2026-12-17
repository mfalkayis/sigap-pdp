<?php

namespace App\Enums;

enum ReportType: string
{
    case PDPC = 'PDPC';
    case INDIVIDUAL = 'INDIVIDUAL';
    case EXECUTIVE = 'EXECUTIVE';

    public function label(): string
    {
        return match ($this) {
            self::PDPC => 'Regulator Report (PDPC)',
            self::INDIVIDUAL => 'Individual Notification',
            self::EXECUTIVE => 'Executive Summary',
        };
    }
}