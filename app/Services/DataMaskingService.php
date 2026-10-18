<?php

namespace App\Services;

class DataMaskingService
{
    /**
     * Mask sensitive personal data (emails, national IDs, phone numbers) per NFR-18.
     */
    public function mask(?string $text): ?string
    {
        if (! $text) {
            return null;
        }

        // Mask email: user@example.com -> u***@example.com
        $text = preg_replace_callback('/([a-zA-Z0-9_\-\.]+)@([a-zA-Z0-9_\-\.]+)/', function ($matches) {
            return substr($matches[1], 0, 1) . '***@' . $matches[2];
        }, $text);

        // Mask long numeric sequences (NIK, citizen ID, credit cards, phone numbers): 12345678 -> 1234******78
        $text = preg_replace('/\b(\d{4})\d{4,12}(\d{2})\b/', '$1******$2', $text);

        return $text;
    }
}
