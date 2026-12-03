<?php

namespace App\Filament\Widgets;

use App\Services\FinanceService;
use Filament\Widgets\ChartWidget;

class SalesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Jualan & untung bersih';

    protected ?string $maxHeight = '260px';

    public ?string $filter = '6';

    protected function getFilters(): ?array
    {
        return [
            '3' => '3 bulan',
            '6' => '6 bulan',
            '12' => '12 bulan',
        ];
    }

    protected function getData(): array
    {
        $months = app(FinanceService::class)->monthly((int) ($this->filter ?: 6));

        return [
            'datasets' => [
                [
                    'label' => 'Jualan (RM)',
                    'data' => $months->pluck('sales')->all(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                    'fill' => true,
                ],
                [
                    'label' => 'Untung bersih (RM)',
                    'data' => $months->pluck('net_profit')->all(),
                    'borderColor' => '#16a34a',
                    'backgroundColor' => 'rgba(22, 163, 74, 0.1)',
                    'fill' => true,
                ],
            ],
            'labels' => $months->pluck('label')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
