<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Complète l'entreprise « Douk Démo » avec les données de chaque module livré.
 * Chaque seeder appelé est idempotent : il ne fait rien si ses données existent déjà,
 * et ne touche jamais aux autres entreprises. Lancé par l'installeur à chaque mise à jour.
 */
class DemoModulesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DemoSalesSeeder::class,
            DemoPurchasesSeeder::class,
            DemoTreasurySeeder::class,
            DemoHrSeeder::class,
        ]);

        // Comptabilise ce qui a été créé hors des actions (soldes d'ouverture…) ; sans doublon.
        if ($company = Company::where('slug', 'douk-demo')->first()) {
            Artisan::call('douk:accounting-backfill', ['--company' => $company->id]);
        }
    }
}
