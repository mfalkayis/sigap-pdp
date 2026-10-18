<?php

namespace App\Enums;

enum PersonalDataInvolvement: string
{
    case YES = 'YES';
    case NO = 'NO';
    case UNSURE = 'UNSURE';

    public function label(): string
    {
        return match ($this) {
            self::YES => 'Yes',
            self::NO => 'No',
            self::UNSURE => 'Unsure',
        };
    }
}
