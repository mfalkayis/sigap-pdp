<?php

namespace App\Enums;

enum ReportType: string
{
    case PDPC = 'PDPC';
    case INDIVIDUAL = 'INDIVIDUAL';
    case EXECUTIVE = 'EXECUTIVE';

    public function label(): string
    {
        return match ($this) {
            self::PDPC => 'Laporan Regulator (UU PDP)',
            self::INDIVIDUAL => 'Pemberitahuan Individu Terdampak',
            self::EXECUTIVE => 'Ringkasan Eksekutif Manajemen',
        };
    }
}