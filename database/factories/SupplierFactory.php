<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'company',
            'name' => fake()->unique()->company(),
            'phone' => fake()->numerify('33 ### ## ##'),
            'city' => 'Dakar',
            'payment_terms' => 30,
            'is_active' => true,
        ];
    }
}
