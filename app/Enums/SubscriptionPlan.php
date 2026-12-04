<?php

namespace App\Enums;

enum SubscriptionPlan: string
{
    case FREE = 'FREE';
    case PREMIUM = 'PREMIUM';

    public function label(): string
    {
        return match ($this) {
            self::FREE => 'Free Plan',
            self::PREMIUM => 'Premium Plan',
        };
    }

    public function maxActiveIncidents(): ?int
    {
        return match ($this) {
            self::FREE => 3,
            self::PREMIUM => null, // Unlimited
        };
    }

    public function maxActiveUsers(): ?int
    {
        return match ($this) {
            self::FREE => 3,
            self::PREMIUM => null, // Unlimited
        };
    }
}
