<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentStatus: string implements HasColor, HasLabel
{
    case Dijadual = 'dijadual';
    case Selesai = 'selesai';
    case TakDatang = 'tak_datang';
    case Batal = 'batal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Dijadual => 'Dijadual',
            self::Selesai => 'Selesai',
            self::TakDatang => 'Tak datang',
            self::Batal => 'Batal',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Dijadual => 'info',
            self::Selesai => 'success',
            self::TakDatang => 'warning',
            self::Batal => 'danger',
        };
    }

    /**
     * Status yang masih "pegang" slot masa.
     *
     * @return array<self>
     */
    public static function blocking(): array
    {
        return [self::Dijadual, self::Selesai];
    }
}
