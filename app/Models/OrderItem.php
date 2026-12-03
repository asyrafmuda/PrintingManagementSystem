<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'service_id',
        'description',
        'quantity',
        'unit_price',
        'line_total',
        'material_cost',
        'machine_cost',
    ];

    protected $attributes = [
        'quantity' => 1,
        'unit_price' => 0,
        'line_total' => 0,
        'material_cost' => 0,
        'machine_cost' => 0,
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'material_cost' => 'decimal:4',
            'machine_cost' => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OrderItem $item): void {
            // Simpan kos semasa order dibuat supaya laporan lama tak berubah bila kos servis dikemas kini.
            if ($item->service && (float) $item->material_cost === 0.0 && (float) $item->machine_cost === 0.0) {
                $item->material_cost = $item->service->material_cost;
                $item->machine_cost = $item->service->machine_cost;
            }
        });

        static::saving(function (OrderItem $item): void {
            $item->quantity = max(1, (int) $item->quantity);
            $item->line_total = round($item->quantity * (float) $item->unit_price, 2);
        });

        static::saved(fn (OrderItem $item) => $item->order?->recalculateTotals());
        static::deleted(fn (OrderItem $item) => $item->order?->recalculateTotals());
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function displayName(): string
    {
        $name = $this->service?->name ?? 'Item';

        return filled($this->description) ? $name.' – '.$this->description : $name;
    }
}
