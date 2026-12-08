<?php

namespace Tests;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Crée un utilisateur membre d'une entreprise (avec le rôle donné), le connecte
     * et définit l'entreprise active pour les créations directes de modèles.
     *
     * @return array{0: User, 1: Company}
     */
    protected function actingAsMember(CompanyRole $role = CompanyRole::Owner, ?Company $company = null): array
    {
        $user = User::factory()->create();
        $company ??= Company::factory()->create();
        $company->addMember($user, $role);

        $this->actingAs($user->fresh());
        $this->useCompany($company);

        return [$user->fresh(), $company];
    }

    protected function useCompany(Company $company): void
    {
        app(CurrentCompany::class)->set($company);
    }
}
