<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ExpenseCategory: string implements HasColor, HasLabel
{
    case Modal = 'modal';
    case Stok = 'stok';
    case Penyelenggaraan = 'penyelenggaraan';
    case Operasi = 'operasi';
    case Pemasaran = 'pemasaran';
    case AmbilUntung = 'ambil_untung';
    case Lain = 'lain';

    public function getLabel(): string
    {
        return match ($this) {
            self::Modal => 'Modal (printer, alat)',
            self::Stok => 'Beli stok (kertas, dakwat)',
            self::Penyelenggaraan => 'Servis & alat ganti printer',
            self::Operasi => 'Operasi (elektrik, internet)',
            self::Pemasaran => 'Pemasaran',
            self::AmbilUntung => 'Ambil untung',
            self::Lain => 'Lain-lain',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Modal => 'primary',
            self::Stok => 'info',
            self::Penyelenggaraan => 'warning',
            self::AmbilUntung => 'success',
            default => 'gray',
        };
    }

    /**
     * Belanja yang ditolak dari untung bersih (bukan dari tabung stok / mesin).
     *
     * @return array<self>
     */
    public static function chargedToProfit(): array
    {
        return [self::Operasi, self::Pemasaran, self::Lain];
    }
}
