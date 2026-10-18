<?php

namespace App\Enums;

enum UserRole: string
{
    case DPO = 'DPO';
    case IT_STAFF = 'IT_STAFF';
    case MANAGEMENT = 'MANAGEMENT';

    public function label(): string
    {
        return match ($this) {
            self::DPO => 'Data Protection Officer',
            self::IT_STAFF => 'IT Staff',
            self::MANAGEMENT => 'Management',
        };
    }
}
