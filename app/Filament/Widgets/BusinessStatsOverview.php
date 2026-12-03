<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\FinanceService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Jualan';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $finance = app(FinanceService::class);
        $now = CarbonImmutable::now();

        $today = $finance->summary($now->startOfDay(), $now->endOfDay());
        $month = $finance->summary($now->startOfMonth(), $now->endOfMonth());
        $lastMonth = $finance->summary($now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth());

        $lastSevenDays = collect(range(6, 0))
            ->map(fn (int $daysAgo): float => (float) Order::query()
                ->notCancelled()
                ->whereDate('created_at', $now->subDays($daysAgo)->toDateString())
                ->sum('total'))
            ->all();

        $open = Order::query()->open()->count();
        $late = Order::query()->open()->where('due_at', '<', $now)->count();
        $ready = Order::query()->where('status', OrderStatus::Siap->value)->count();

        $trend = $month['sales'] >= $lastMonth['sales'];

        return [
            Stat::make('Jualan hari ini', Money::format($today['sales']))
                ->description($today['orders'].' order · diterima '.Money::format($today['received']))
                ->chart($lastSevenDays)
                ->color('primary'),
            Stat::make('Jualan bulan ini', Money::format($month['sales']))
                ->description('Bulan lepas '.Money::format($lastMonth['sales']))
                ->descriptionIcon($trend ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($trend ? 'success' : 'warning'),
            Stat::make('Untung bersih bulan ini', Money::format($month['net_profit']))
                ->description('Belum dibayar: '.Money::format($month['outstanding']))
                ->color($month['net_profit'] >= 0 ? 'success' : 'danger'),
            Stat::make('Order aktif', (string) $open)
                ->description(collect([
                    $ready > 0 ? $ready.' siap tunggu ambil' : null,
                    $late > 0 ? $late.' lewat' : null,
                ])->filter()->implode(' · ') ?: 'Semua on track')
                ->color($late > 0 ? 'danger' : 'gray'),
        ];
    }
}
