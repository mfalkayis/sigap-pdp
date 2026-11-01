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
            self::SUCCESS => 'Berhasil (200 OK)',
            self::FAILED => 'Gagal / Ditolak',
            self::TIMEOUT => 'Batas Waktu Terlampaui (> 45s)',
        };
    }
}