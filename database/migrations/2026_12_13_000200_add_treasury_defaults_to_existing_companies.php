<?php

use App\Models\TreasuryAccount;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Donne aux entreprises existantes une « Caisse principale » et les catégories de recettes / dépenses usuelles.
 * Ajout uniquement : une entreprise qui a déjà une caisse ou des catégories n'est pas modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (DB::table('companies')->get(['id', 'currency']) as $company) {
            if (! DB::table('treasury_accounts')->where('company_id', $company->id)->exists()) {
                DB::table('treasury_accounts')->insert([
                    'company_id' => $company->id, 'name' => 'Caisse principale', 'type' => 'cash',
                    'currency' => $company->currency ?: 'XOF', 'opening_balance' => 0, 'is_default' => true,
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            if (! DB::table('transaction_categories')->where('company_id', $company->id)->exists()) {
                foreach (TreasuryAccount::DEFAULT_CATEGORIES as $direction => $names) {
                    foreach ($names as $name) {
                        DB::table('transaction_categories')->insert([
                            'company_id' => $company->id, 'name' => $name, 'direction' => $direction,
                            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Rien : on ne supprime pas des données qui ont pu être utilisées.
    }
};
