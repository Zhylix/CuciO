<?php

namespace Database\Factories;

use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleTypeFactory extends Factory
{
    protected $model = VehicleType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Motorcycle', 'Small Car', 'SUV / MPV', 'Pickup / Van']),
            'code' => strtoupper(fake()->unique()->lexify('VT-???')),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
