<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'company',
            'name' => fake()->unique()->company(),
            'phone' => fake()->numerify('77 ### ## ##'),
            'city' => 'Dakar',
            'payment_terms' => 0,
            'credit_limit' => 0,
            'is_active' => true,
        ];
    }
}
