<?php

namespace Database\Factories;

use App\Models\Washer;
use Illuminate\Database\Eloquent\Factories\Factory;

class WasherFactory extends Factory
{
    protected $model = Washer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'commission_type' => 'percentage',
            'commission_value' => 15,
            'is_active' => true,
        ];
    }
}
