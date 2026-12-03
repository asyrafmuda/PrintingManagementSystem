<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    case BelumBayar = 'belum_bayar';
    case Separa = 'separa';
    case Dibayar = 'dibayar';

    public function getLabel(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum bayar',
            self::Separa => 'Bayar separa',
            self::Dibayar => 'Dah bayar',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::BelumBayar => 'danger',
            self::Separa => 'warning',
            self::Dibayar => 'success',
        };
    }
}
