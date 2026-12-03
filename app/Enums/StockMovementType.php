<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StockMovementType: string implements HasColor, HasLabel
{
    case Masuk = 'masuk';
    case Guna = 'guna';
    case Pulang = 'pulang';
    case Laras = 'laras';

    public function getLabel(): string
    {
        return match ($this) {
            self::Masuk => 'Stok masuk',
            self::Guna => 'Guna untuk order',
            self::Pulang => 'Pulang (order batal)',
            self::Laras => 'Pelarasan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Masuk, self::Pulang => 'success',
            self::Guna => 'danger',
            self::Laras => 'gray',
        };
    }
}
