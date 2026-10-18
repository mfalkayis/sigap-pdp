<?php

namespace App\Enums;

enum TimelineOrigin: string
{
    case AI = 'AI';
    case MANUAL = 'MANUAL';

    public function label(): string
    {
        return match ($this) {
            self::AI => 'AI Extracted',
            self::MANUAL => 'Manual Entry',
        };
    }
}
