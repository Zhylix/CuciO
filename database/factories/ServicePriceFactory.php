<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServicePriceFactory extends Factory
{
    protected $model = ServicePrice::class;

    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'vehicle_type_id' => VehicleType::factory(),
            'price' => fake()->numberBetween(15000, 150000),
            'is_active' => true,
        ];
    }
}
