<?php

namespace App\Models;

use App\Enums\ServiceCategory;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'unit',
        'description',
        'material_cost',
        'machine_cost',
        'is_active',
        'is_public',
        'needs_appointment',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'category' => ServiceCategory::class,
            'material_cost' => 'decimal:4',
            'machine_cost' => 'decimal:4',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'needs_appointment' => 'boolean',
        ];
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(ServicePriceTier::class)->orderBy('min_quantity');
    }

    public function stockUsages(): HasMany
    {
        return $this->hasMany(ServiceStockUsage::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_public', true);
    }

    /**
     * Harga seunit ikut kuantiti: ambil tier dengan kuantiti minimum paling tinggi yang layak.
     */
    public function priceFor(int $quantity): float
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : $this->priceTiers()->get();

        if ($tiers->isEmpty()) {
            return 0.0;
        }

        $quantity = max(1, $quantity);

        $tier = $tiers->sortByDesc('min_quantity')->first(fn (ServicePriceTier $tier): bool => $tier->min_quantity <= $quantity)
            ?? $tiers->sortBy('min_quantity')->first();

        return (float) $tier->price;
    }

    public function startingPrice(): ?float
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : $this->priceTiers()->get();

        $lowest = $tiers->min('price');

        return $lowest === null ? null : (float) $lowest;
    }

    public function basePrice(): ?float
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : $this->priceTiers()->get();

        $first = $tiers->sortBy('min_quantity')->first();

        return $first ? (float) $first->price : null;
    }

    public function unitCost(): float
    {
        return (float) $this->material_cost + (float) $this->machine_cost;
    }

    public function labelWithPrice(): string
    {
        $price = $this->basePrice();

        return $price === null
            ? $this->name
            : sprintf('%s (RM%s / %s)', $this->name, number_format($price, 2), $this->unit);
    }
}
