<?php

namespace App\Enums;

enum EvidenceType: string
{
    case LOG = 'LOG';
    case NARRATIVE = 'NARRATIVE';

    public function label(): string
    {
        return match ($this) {
            self::LOG => 'Technical Server Log',
            self::NARRATIVE => 'Investigation Narrative',
        };
    }
}
