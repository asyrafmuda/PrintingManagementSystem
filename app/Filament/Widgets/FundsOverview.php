<?php

namespace App\Filament\Widgets;

use App\Services\FinanceService;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FundsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Tabung & modal';

    protected ?string $description = 'Setiap bayaran pelanggan dipecah: kos bahan → Tabung Stok, simpanan mesin → Tabung Mesin, selebihnya untung.';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $finance = app(FinanceService::class);
        $funds = $finance->funds();
        $payback = $finance->payback();

        return [
            Stat::make('Tabung Stok', Money::format($funds['stok']))
                ->description($funds['stok'] < 0 ? 'Negatif = stok dibeli guna modal, belum pulang' : 'Guna untuk beli kertas & dakwat')
                ->color($funds['stok'] < 0 ? 'warning' : 'info'),
            Stat::make('Tabung Mesin', Money::format($funds['mesin']))
                ->description('Untuk servis / ganti printer')
                ->color('gray'),
            Stat::make('Tabung Untung', Money::format($funds['untung']))
                ->description('Untung bersih tolak duit yang dah diambil')
                ->color($funds['untung'] >= 0 ? 'success' : 'danger'),
            Stat::make('Modal pulang', $payback['percent'].'%')
                ->description($payback['capital'] > 0
                    ? Money::format(max(0, $payback['recovered'])).' / '.Money::format($payback['capital']).' · baki '.Money::format($payback['remaining'])
                    : 'Rekod modal di menu Belanja')
                ->color($payback['percent'] >= 100 ? 'success' : 'primary'),
        ];
    }
}
