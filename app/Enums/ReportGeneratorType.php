<?php

namespace App\Enums;

enum ReportGeneratorType: string
{
    case AI = 'AI';
    case TEMPLATE = 'TEMPLATE';

    public function label(): string
    {
        return match ($this) {
            self::AI => 'AI Generated',
            self::TEMPLATE => 'Standard Template',
        };
    }
}