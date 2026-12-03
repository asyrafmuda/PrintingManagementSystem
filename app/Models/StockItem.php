<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    protected $fillable = [
        'name',
        'unit',
        'quantity',
        'reorder_level',
        'cost_per_unit',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'reorder_level' => 'decimal:4',
            'cost_per_unit' => 'decimal:4',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest()->orderByDesc('id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(ServiceStockUsage::class);
    }

    public function scopeLow(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<=', 'reorder_level');
    }

    public function isLow(): bool
    {
        return (float) $this->quantity <= (float) $this->reorder_level;
    }

    /**
     * Rekod pergerakan stok. Kuantiti positif = masuk, negatif = keluar.
     */
    public function adjust(float $quantity, StockMovementType $type, ?string $notes = null, ?int $orderId = null, ?int $expenseId = null): StockMovement
    {
        return $this->movements()->create([
            'type' => $type,
            'quantity' => $quantity,
            'notes' => $notes,
            'order_id' => $orderId,
            'expense_id' => $expenseId,
            'user_id' => auth()->id(),
        ]);
    }

    public function formattedQuantity(): string
    {
        $value = (float) $this->quantity;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;

        return number_format($value, $decimals).' '.$this->unit;
    }
}
