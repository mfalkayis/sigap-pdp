<?php

namespace App\Enums;

enum AssessmentMethod: string
{
    case RULE = 'RULE';
    case AI = 'AI';

    public function label(): string
    {
        return match ($this) {
            self::RULE => 'Rule-Based Engine',
            self::AI => 'AI Assisted Model',
        };
    }
}
