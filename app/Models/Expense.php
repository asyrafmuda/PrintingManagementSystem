<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    protected $fillable = [
        'date',
        'category',
        'description',
        'amount',
        'stock_item_id',
        'stock_quantity',
        'receipt',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'category' => ExpenseCategory::class,
            'amount' => 'decimal:2',
            'stock_quantity' => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        // Belanja beli stok terus tambah kuantiti stok (dan kemas kini kos seunit terkini).
        static::saved(function (Expense $expense): void {
            if (! $expense->wasRecentlyCreated && ! $expense->wasChanged(['category', 'stock_item_id', 'stock_quantity', 'amount'])) {
                return;
            }

            $expense->stockMovements()->get()->each->delete();

            if ($expense->category !== ExpenseCategory::Stok || ! $expense->stock_item_id || (float) $expense->stock_quantity <= 0) {
                return;
            }

            $item = StockItem::query()->find($expense->stock_item_id);

            if (! $item) {
                return;
            }

            $item->adjust((float) $expense->stock_quantity, StockMovementType::Masuk, 'Belian: '.$expense->description, expenseId: $expense->id);
            $item->forceFill(['cost_per_unit' => round((float) $expense->amount / (float) $expense->stock_quantity, 4)])->save();
        });

        static::deleting(function (Expense $expense): void {
            $expense->stockMovements()->get()->each->delete();
        });
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
