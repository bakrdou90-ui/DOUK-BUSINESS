<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\CurrentCompany;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration (facultatif) : php artisan db:seed --class=DemoSeeder
 * Crée une entreprise « Douk Démo » uniquement si elle n'existe pas. Ne touche à aucune donnée existante.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Company::where('slug', 'douk-demo')->exists()) {
            $this->command?->info('L\'entreprise de démonstration existe déjà.');

            return;
        }

        $company = Company::create(['name' => 'Douk Démo', 'city' => 'Dakar', 'country' => 'SN', 'currency' => 'XOF']);
        app(CurrentCompany::class)->set($company);

        if ($admin = User::where('is_super_admin', true)->first()) {
            $company->addMember($admin, CompanyRole::Owner);
        }

        $main = Warehouse::where('is_default', true)->first();
        $shop = Warehouse::create(['name' => 'Boutique Plateau', 'code' => 'PLAT']);

        $categories = collect(['Alimentation', 'Boissons', 'Hygiène', 'Services'])
            ->mapWithKeys(fn ($name) => [$name => Category::create(['name' => $name])]);

        $products = [
            ['Riz parfumé 25 kg', 'Alimentation', 'sac', 12500, 15000, 10, 48],
            ['Huile végétale 5 L', 'Alimentation', 'bidon', 5200, 6500, 12, 9],
            ['Sucre en poudre 1 kg', 'Alimentation', 'kg', 550, 700, 50, 210],
            ['Eau minérale 1,5 L', 'Boissons', 'pack', 1800, 2400, 20, 64],
            ['Jus de bissap 1 L', 'Boissons', 'bouteille', 600, 1000, 24, 15],
            ['Savon de Marseille', 'Hygiène', 'pièce', 300, 500, 40, 120],
            ['Lessive 1 kg', 'Hygiène', 'paquet', 1100, 1500, 15, 4],
        ];

        $stock = app(StockService::class);
        foreach ($products as [$name, $category, $unit, $buy, $sell, $min, $qty]) {
            $product = Product::create([
                'name' => $name, 'category_id' => $categories[$category]->id, 'type' => 'product', 'unit' => $unit,
                'purchase_price' => $buy, 'sale_price' => $sell, 'tax_rate' => 18, 'min_stock' => $min,
            ]);
            $stock->record($product, $main, StockMovementType::In, $qty, $buy, 'BL-DEMO', 'Stock initial');
            if ($qty > 20) {
                $stock->transfer($product, $main, $shop, round($qty / 4));
            }
        }

        Product::create([
            'name' => 'Livraison à domicile', 'category_id' => $categories['Services']->id, 'type' => 'service',
            'unit' => 'course', 'sale_price' => 2000, 'tax_rate' => 0,
        ]);

        $this->command?->info('Entreprise de démonstration « Douk Démo » créée.');

        $this->call(DemoModulesSeeder::class);
    }
}
