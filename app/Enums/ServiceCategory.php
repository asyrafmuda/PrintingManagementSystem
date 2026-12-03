<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ServiceCategory: string implements HasColor, HasLabel
{
    case Gambar = 'gambar';
    case Cetak = 'cetak';
    case Buku = 'buku';
    case Jilid = 'jilid';

    public function getLabel(): string
    {
        return match ($this) {
            self::Gambar => 'Gambar',
            self::Cetak => 'Cetak & photostat',
            self::Buku => 'Buku & modul',
            self::Jilid => 'Jilid & lain-lain',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Gambar => 'info',
            self::Cetak => 'gray',
            self::Buku => 'success',
            self::Jilid => 'warning',
        };
    }
}
