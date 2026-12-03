<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CustomerType: string implements HasColor, HasLabel
{
    case Umum = 'umum';
    case Cikgu = 'cikgu';
    case IbuBapa = 'ibu_bapa';
    case Pelajar = 'pelajar';
    case Organisasi = 'organisasi';

    public function getLabel(): string
    {
        return match ($this) {
            self::Umum => 'Orang awam',
            self::Cikgu => 'Cikgu',
            self::IbuBapa => 'Ibu bapa',
            self::Pelajar => 'Pelajar',
            self::Organisasi => 'Sekolah / organisasi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Umum => 'gray',
            self::Cikgu => 'success',
            self::IbuBapa => 'info',
            self::Pelajar => 'warning',
            self::Organisasi => 'primary',
        };
    }
}
