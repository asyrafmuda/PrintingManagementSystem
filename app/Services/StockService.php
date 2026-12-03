<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\StockItem;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Selaraskan stok dengan status order.
     *
     * - Order Siap / Selesai: stok yang diperlukan item order ditolak.
     * - Status lain (termasuk Batal): stok yang pernah ditolak dipulangkan.
     * - Kalau item diubah selepas stok ditolak, hanya bezanya sahaja yang dilaras.
     *
     * Selamat dipanggil berulang kali (idempotent).
     */
    public function syncForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order->unsetRelation('items');

            $target = $order->status->consumesStock() ? $this->requirementsFor($order) : [];
            $current = $this->currentlyUsed($order);

            foreach (array_unique([...array_keys($target), ...array_keys($current)]) as $stockItemId) {
                $delta = round(($target[$stockItemId] ?? 0) - ($current[$stockItemId] ?? 0), 4);

                if (abs($delta) < 0.0001) {
                    continue;
                }

                StockItem::query()->find($stockItemId)?->adjust(
                    -$delta,
                    $delta > 0 ? StockMovementType::Guna : StockMovementType::Pulang,
                    $delta > 0 ? 'Order '.$order->code : 'Order '.$order->code.' ('.$order->status->getLabel().')',
                    orderId: $order->id,
                );
            }

            $deductedAt = $order->status->consumesStock() ? ($order->stock_deducted_at ?? now()) : null;

            if ($order->stock_deducted_at?->toDateTimeString() !== $deductedAt?->toDateTimeString()) {
                $order->forceFill(['stock_deducted_at' => $deductedAt])->saveQuietly();
            }
        });
    }

    /**
     * @return array<int, float> stock_item_id => kuantiti diperlukan
     */
    public function requirementsFor(Order $order): array
    {
        $order->loadMissing('items.service.stockUsages');

        $needed = [];

        foreach ($order->items as $item) {
            foreach ($item->service?->stockUsages ?? [] as $usage) {
                $needed[$usage->stock_item_id] = ($needed[$usage->stock_item_id] ?? 0)
                    + $item->quantity * (float) $usage->quantity_per_unit;
            }
        }

        return array_map(fn (float $quantity) => round($quantity, 4), $needed);
    }

    /**
     * Stok bersih yang sedang "dipegang" oleh order ini (guna - pulang).
     *
     * @return array<int, float>
     */
    protected function currentlyUsed(Order $order): array
    {
        return $order->stockMovements()
            ->whereIn('type', [StockMovementType::Guna->value, StockMovementType::Pulang->value])
            ->get(['stock_item_id', 'quantity'])
            ->groupBy('stock_item_id')
            ->map(fn ($movements) => round(-(float) $movements->sum('quantity'), 4))
            ->filter(fn (float $quantity) => abs($quantity) >= 0.0001)
            ->all();
    }
}
