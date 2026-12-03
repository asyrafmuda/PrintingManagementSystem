<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OrderSource: string implements HasLabel
{
    case WhatsApp = 'whatsapp';
    case WalkIn = 'walk_in';
    case Portal = 'portal';

    public function getLabel(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp',
            self::WalkIn => 'Datang sendiri',
            self::Portal => 'Portal pelanggan',
        };
    }
}
