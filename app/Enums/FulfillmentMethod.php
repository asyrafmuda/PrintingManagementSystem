<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FulfillmentMethod: string implements HasLabel
{
    case Ambil = 'ambil';
    case Hantar = 'hantar';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ambil => 'Ambil sendiri (lobi)',
            self::Hantar => 'Hantar',
        };
    }
}
