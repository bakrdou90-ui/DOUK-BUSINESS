<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'product',
            'name' => fake()->unique()->words(3, true),
            'unit' => 'unité',
            'purchase_price' => 1000,
            'sale_price' => 1500,
            'tax_rate' => 18,
            'min_stock' => 5,
            'track_stock' => true,
            'is_active' => true,
        ];
    }
}
