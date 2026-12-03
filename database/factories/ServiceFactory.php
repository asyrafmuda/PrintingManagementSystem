<?php

namespace Database\Factories;

use App\Enums\ServiceCategory;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Servis '.fake()->unique()->word(),
            'category' => ServiceCategory::Cetak,
            'unit' => 'muka',
            'material_cost' => 0.05,
            'machine_cost' => 0.02,
            'is_active' => true,
            'is_public' => true,
        ];
    }

    /**
     * @param  array<int, float>  $tiers  min_quantity => price
     */
    public function withTiers(array $tiers): static
    {
        return $this->afterCreating(function (Service $service) use ($tiers): void {
            foreach ($tiers as $minQuantity => $price) {
                $service->priceTiers()->create(['min_quantity' => $minQuantity, 'price' => $price]);
            }
        });
    }
}
