<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'code' => strtoupper(fake()->unique()->lexify('SRV-????')),
            'vehicle_type_id' => VehicleType::factory(),
            'is_addon' => false,
            'price' => fake()->numberBetween(20000, 150000),
            'estimated_minutes' => 30,
            'is_active' => true,
        ];
    }
}
