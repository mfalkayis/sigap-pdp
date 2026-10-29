<?php

namespace App\Enums;

enum ReportGeneratorType: string
{
    case AI = 'AI';
    case TEMPLATE = 'TEMPLATE';

    public function label(): string
    {
        return match ($this) {
            self::AI => 'Dihasilkan oleh AI',
            self::TEMPLATE => 'Dihasilkan dari Template Standar',
        };
    }
}