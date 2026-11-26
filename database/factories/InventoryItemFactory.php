<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'sku' => strtoupper(fake()->unique()->lexify('INV-????')),
            'name' => fake()->words(2, true),
            'unit' => 'ml',
            'current_stock' => 1000,
            'min_stock' => 100,
            'unit_cost' => 50,
            'is_active' => true,
        ];
    }
}
