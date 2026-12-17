<?php

namespace App\Enums;

enum AiRequestStatus: string
{
    case SUCCESS = 'SUCCESS';
    case FAILED = 'FAILED';
    case TIMEOUT = 'TIMEOUT';

    public function label(): string
    {
        return match ($this) {
            self::SUCCESS => 'Success (200 OK)',
            self::FAILED => 'Failed / Rejected',
            self::TIMEOUT => 'Timeout Exceeded (> 45s)',
        };
    }
}