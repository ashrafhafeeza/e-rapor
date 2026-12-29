<?php

namespace App\Domains\ReportCard;

enum PredikatSikap: string
{
    case SangatBaik = 'sangat_baik';
    case Baik = 'baik';
    case Cukup = 'cukup';
    case PerluBimbingan = 'perlu_bimbingan';

    public function label(): string
    {
        return match ($this) {
            self::SangatBaik => 'Sangat Baik',
            self::Baik => 'Baik',
            self::Cukup => 'Cukup',
            self::PerluBimbingan => 'Perlu Bimbingan',
        };
    }
}
