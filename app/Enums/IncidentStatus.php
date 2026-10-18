<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case UNDER_ASSESSMENT = 'UNDER_ASSESSMENT';
    case AWAITING_MANUAL_DECISION = 'AWAITING_MANUAL_DECISION';
    case NOTIFIABLE = 'NOTIFIABLE';
    case NOT_NOTIFIABLE = 'NOT_NOTIFIABLE';
    case COMPLETED = 'COMPLETED';
    case LOGGED_NO_PERSONAL_DATA = 'LOGGED_NO_PERSONAL_DATA';

    public function label(): string
    {
        return match ($this) {
            self::UNDER_ASSESSMENT => 'Under Assessment',
            self::AWAITING_MANUAL_DECISION => 'Awaiting DPO Decision',
            self::NOTIFIABLE => 'Notifiable (72h Deadline)',
            self::NOT_NOTIFIABLE => 'Not Notifiable',
            self::COMPLETED => 'Completed',
            self::LOGGED_NO_PERSONAL_DATA => 'Logged - No Personal Data',
        };
    }
}
