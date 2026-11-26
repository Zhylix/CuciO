<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'plate_number' => strtoupper(fake()->bothify('B #### ???')),
            'is_member' => false,
            'visit_count' => 0,
        ];
    }
}
