<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'stock_item_id',
        'type',
        'quantity',
        'order_id',
        'expense_id',
        'user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (StockMovement $movement): void {
            StockItem::query()->whereKey($movement->stock_item_id)->increment('quantity', (float) $movement->quantity);
        });

        static::deleted(function (StockMovement $movement): void {
            StockItem::query()->whereKey($movement->stock_item_id)->decrement('quantity', (float) $movement->quantity);
        });
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
