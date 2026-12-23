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

        // Mask Singapore NRIC/FIN: S1234567A -> S*****67A
        $text = preg_replace('/\b([STFG])\d{5}(\d{2}[A-Z])\b/', '$1*****$2', $text);

        // Mask formatted credit cards (hyphens or spaces): 4532-1234-5678-9012 -> 4532-****-****-9012
        $text = preg_replace('/\b(\d{4})[-\s]\d{4}[-\s]\d{4}[-\s](\d{4})\b/', '$1-****-****-$2', $text);

        // Mask formatted international/local phone numbers: +62 812-3456-7890 -> +62 812-****-7890
        $text = preg_replace('/(?<!\w)(\+?\d{1,3}[-\s]?\d{2,4})[-\s]\d{3,4}[-\s](\d{3,4})\b/', '$1-****-$2', $text);

        // Mask long numeric sequences (NIK, citizen ID, credit cards, phone numbers): 12345678 -> 1234******78
        $text = preg_replace('/\b(\d{4})\d{4,12}(\d{2})\b/', '$1******$2', $text);

        return $text;
    }
}
