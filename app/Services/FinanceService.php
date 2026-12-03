<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Kira duit bisnes ikut konsep 3 tabung:
 *  - Tabung stok  : kos bahan (kertas + dakwat) dari setiap jualan, untuk beli stok semula.
 *  - Tabung mesin : simpanan untuk servis / ganti printer.
 *  - Untung bersih: baki selepas tolak dua tabung di atas dan belanja operasi.
 */
class FinanceService
{
    /**
     * Ringkasan untuk satu tempoh (null = sepanjang masa).
     *
     * @return array<string, float|int>
     */
    public function summary(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $orders = $this->orders($from, $to);
        $expenses = $this->expensesByCategory($from, $to);

        $split = $this->splitOrders($orders);
        $operating = $this->sumCategories($expenses, ExpenseCategory::chargedToProfit());

        return [
            'orders' => $orders->count(),
            'sales' => round((float) $orders->sum('total'), 2),
            'received' => $split['received'],
            'outstanding' => round((float) $orders->sum(fn (Order $order) => $order->balanceDue()), 2),
            'material' => $split['stok'],
            'machine' => $split['mesin'],
            'gross_profit' => $split['untung'],
            'operating_expenses' => $operating,
            'net_profit' => round($split['untung'] - $operating, 2),
            'stock_purchases' => $expenses[ExpenseCategory::Stok->value] ?? 0.0,
            'maintenance' => $expenses[ExpenseCategory::Penyelenggaraan->value] ?? 0.0,
            'capital' => $expenses[ExpenseCategory::Modal->value] ?? 0.0,
            'owner_withdrawals' => $expenses[ExpenseCategory::AmbilUntung->value] ?? 0.0,
        ];
    }

    /**
     * Baki semasa setiap tabung (sepanjang masa).
     *
     * @return array{stok: float, mesin: float, untung: float}
     */
    public function funds(): array
    {
        $all = $this->summary();

        return [
            'stok' => round($all['material'] - $all['stock_purchases'], 2),
            'mesin' => round($all['machine'] - $all['maintenance'], 2),
            'untung' => round($all['net_profit'] - $all['owner_withdrawals'], 2),
        ];
    }

    /**
     * Status modal pulang: duit yang dijana (selepas bahan & belanja operasi) berbanding modal.
     *
     * @return array{capital: float, recovered: float, remaining: float, percent: float}
     */
    public function payback(): array
    {
        $all = $this->summary();

        $capital = $all['capital'];
        $recovered = round($all['received'] - $all['material'] - $all['operating_expenses'], 2);

        return [
            'capital' => $capital,
            'recovered' => $recovered,
            'remaining' => round(max(0, $capital - $recovered), 2),
            'percent' => $capital > 0 ? round(min(100, max(0, $recovered / $capital * 100)), 1) : 0.0,
        ];
    }

    /**
     * Laporan bulanan untuk N bulan terakhir (termasuk bulan ini).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function monthly(int $months = 12): Collection
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths($months - 1);

        return collect(range(0, $months - 1))->map(function (int $offset) use ($start): array {
            $from = $start->addMonths($offset);
            $to = $from->endOfMonth();

            return ['month' => $from, 'label' => $from->translatedFormat('M Y')] + $this->summary($from, $to);
        });
    }

    /**
     * Servis paling laku dalam satu tempoh.
     *
     * @return Collection<int, array{name: string, quantity: int, sales: float}>
     */
    public function topServices(?CarbonInterface $from = null, ?CarbonInterface $to = null, int $limit = 5): Collection
    {
        return $this->orders($from, $to, withItems: true)
            ->flatMap->items
            ->groupBy(fn ($item) => $item->service?->name ?? 'Lain-lain')
            ->map(fn (Collection $items, string $name): array => [
                'name' => $name,
                'quantity' => (int) $items->sum('quantity'),
                'sales' => round((float) $items->sum('line_total'), 2),
            ])
            ->sortByDesc('sales')
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, Order>
     */
    protected function orders(?CarbonInterface $from, ?CarbonInterface $to, bool $withItems = false): Collection
    {
        return Order::query()
            ->notCancelled()
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to))
            ->when($withItems, fn ($query) => $query->with('items.service'))
            ->get();
    }

    /**
     * @return array<string, float>
     */
    protected function expensesByCategory(?CarbonInterface $from, ?CarbonInterface $to): array
    {
        return Expense::query()
            ->when($from, fn ($query) => $query->whereDate('date', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->whereDate('date', '<=', $to->toDateString()))
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($value) => round((float) $value, 2))
            ->all();
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{received: float, stok: float, mesin: float, untung: float}
     */
    protected function splitOrders(Collection $orders): array
    {
        $totals = ['received' => 0.0, 'stok' => 0.0, 'mesin' => 0.0, 'untung' => 0.0];

        foreach ($orders as $order) {
            foreach ($order->fundSplit() as $key => $value) {
                $totals[$key] += $value;
            }
        }

        return array_map(fn (float $value) => round($value, 2), $totals);
    }

    /**
     * @param  array<string, float>  $expenses
     * @param  array<ExpenseCategory>  $categories
     */
    protected function sumCategories(array $expenses, array $categories): float
    {
        return round(array_sum(array_map(fn (ExpenseCategory $category) => $expenses[$category->value] ?? 0.0, $categories)), 2);
    }
}
