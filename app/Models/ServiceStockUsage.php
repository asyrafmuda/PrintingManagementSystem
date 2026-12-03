<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceStockUsage extends Model
{
    protected $fillable = ['service_id', 'stock_item_id', 'quantity_per_unit'];

    protected function casts(): array
    {
        return [
            'quantity_per_unit' => 'decimal:6',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
