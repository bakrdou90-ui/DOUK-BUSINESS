<?php

namespace Database\Factories;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'city' => fake()->city(),
            'currency' => 'XOF',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** Ajoute un membre avec le rôle donné. */
    public function withMember(User $user, CompanyRole $role = CompanyRole::Owner): static
    {
        return $this->afterCreating(fn (Company $company) => $company->addMember($user, $role));
    }
}
