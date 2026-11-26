<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'expense_date' => now()->toDateString(),
            'category' => 'utilities',
            'description' => fake()->sentence(3),
            'amount' => fake()->numberBetween(50000, 500000),
            'payment_method' => 'cash',
        ];
    }
}
