<?php

namespace App\Filament\Pages;

use App\Services\FinanceService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Kewangan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan kewangan';

    protected static ?string $slug = 'laporan';

    protected string $view = 'filament.pages.reports';

    public string $period = 'this_month';

    /**
     * @return array<string, string>
     */
    public function getPeriodOptions(): array
    {
        return [
            'this_month' => 'Bulan ini',
            'last_month' => 'Bulan lepas',
            'this_year' => 'Tahun ini',
            'all' => 'Sepanjang masa',
        ];
    }

    /**
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}
     */
    public function getRange(): array
    {
        $now = CarbonImmutable::now();

        return match ($this->period) {
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$now->startOfYear(), $now->endOfYear()],
            'all' => [null, null],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };
    }

    /**
     * @return array<string, float|int>
     */
    public function getSummary(): array
    {
        return app(FinanceService::class)->summary(...$this->getRange());
    }

    public function getTopServices(): Collection
    {
        return app(FinanceService::class)->topServices(...[...$this->getRange(), 10]);
    }

    public function getMonthly(): Collection
    {
        return app(FinanceService::class)->monthly(12)->reverse()->values();
    }

    /**
     * @return array<string, float>
     */
    public function getFunds(): array
    {
        return app(FinanceService::class)->funds();
    }

    /**
     * @return array<string, float>
     */
    public function getPayback(): array
    {
        return app(FinanceService::class)->payback();
    }
}
