<?php

namespace App\Enums;

enum ReportStatus: string
{
    case DRAFT = 'DRAFT';
    case FINAL = 'FINAL';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf (Dapat Diedit)',
            self::FINAL => 'Final (Terkunci)',
        };
    }
}