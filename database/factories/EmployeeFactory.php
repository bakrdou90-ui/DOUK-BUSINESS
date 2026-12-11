<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'job_title' => 'Vendeur',
            'contract_type' => 'cdi',
            'hired_on' => now()->subYear()->toDateString(),
            'base_salary' => 200000,
            'phone' => fake()->numerify('77 ### ## ##'),
        ];
    }
}
