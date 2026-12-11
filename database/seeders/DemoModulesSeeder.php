<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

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
        ]);
    }
}
