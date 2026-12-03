<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Baru = 'baru';
    case Diproses = 'diproses';
    case Siap = 'siap';
    case Selesai = 'selesai';
    case Batal = 'batal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Diproses => 'Sedang diproses',
            self::Siap => 'Siap (tunggu ambil / hantar)',
            self::Selesai => 'Selesai',
            self::Batal => 'Batal',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Baru => 'info',
            self::Diproses => 'warning',
            self::Siap => 'primary',
            self::Selesai => 'success',
            self::Batal => 'danger',
        };
    }

    /**
     * Status di mana kerja print dah dibuat, jadi stok sepatutnya dah ditolak.
     */
    public function consumesStock(): bool
    {
        return in_array($this, [self::Siap, self::Selesai], true);
    }

    /**
     * @return array<self>
     */
    public static function open(): array
    {
        return [self::Baru, self::Diproses, self::Siap];
    }

    /**
     * Status seterusnya dalam aliran kerja biasa.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Baru => self::Diproses,
            self::Diproses => self::Siap,
            self::Siap => self::Selesai,
            default => null,
        };
    }
}
