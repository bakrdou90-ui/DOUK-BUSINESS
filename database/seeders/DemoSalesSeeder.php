<?php

namespace Database\Seeders;

use App\Actions\Sales\ChangeSaleStatus;
use App\Actions\Sales\DeliverOrder;
use App\Actions\Sales\SaveSale;
use App\Enums\SaleType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\CurrentCompany;
use Illuminate\Database\Seeder;

/**
 * Ventes de démonstration (phase 4) pour l'entreprise « Douk Démo » : php artisan db:seed --class=DemoSalesSeeder
 * N'agit que si l'entreprise de démonstration existe et n'a encore aucun client. Ne touche à aucune autre entreprise.
 */
class DemoSalesSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('slug', 'douk-demo')->first();
        if (! $company) {
            return;
        }

        app(CurrentCompany::class)->set($company);

        if (Customer::exists()) {
            $this->command?->info('Les ventes de démonstration existent déjà.');

            return;
        }

        $customers = collect([
            ['name' => 'Boutique Ndiaye & Fils', 'contact_name' => 'Moussa Ndiaye', 'phone' => '77 123 45 67', 'city' => 'Dakar', 'address' => 'Marché Sandaga', 'payment_terms' => 15, 'credit_limit' => 500000],
            ['name' => 'Supérette Keur Massar', 'contact_name' => 'Awa Diop', 'phone' => '78 234 56 78', 'city' => 'Keur Massar', 'payment_terms' => 30],
            ['name' => 'Restaurant Le Baobab', 'contact_name' => 'Ibrahima Fall', 'phone' => '76 345 67 89', 'city' => 'Saint-Louis', 'tax_id' => '0012345 2G3'],
            ['name' => 'Fatou Sarr', 'type' => 'individual', 'phone' => '70 456 78 90', 'city' => 'Thiès'],
        ])->map(fn ($data) => Customer::create($data));

        Supplier::create(['name' => 'Grands Moulins de Dakar', 'contact_name' => 'Service commercial', 'phone' => '33 849 00 00', 'city' => 'Dakar', 'payment_terms' => 30]);
        Supplier::create(['name' => 'Société Sénégalaise des Boissons', 'phone' => '33 832 10 10', 'city' => 'Rufisque', 'payment_terms' => 45]);

        $products = Product::pluck('id', 'name');
        $line = fn (string $name, float $qty, float $price, float $tax = 18, float $discount = 0) => [
            'product_id' => $products[$name] ?? null, 'description' => $name, 'quantity' => $qty,
            'unit_price' => $price, 'tax_rate' => $tax, 'discount_rate' => $discount,
        ];

        $save = app(SaveSale::class);
        $status = app(ChangeSaleStatus::class);
        $warehouse = Warehouse::where('is_default', true)->first();
        $today = now()->toDateString();

        // Devis brouillon et devis envoyé
        $save->create(SaleType::Quote, ['customer_id' => $customers[2]->id, 'issued_on' => $today, 'due_on' => now()->addDays(30)->toDateString(),
            'lines' => [$line('Riz parfumé 25 kg', 10, 15000), $line('Huile végétale 5 L', 6, 6500), $line('Livraison à domicile', 1, 2000, 0)]]);
        $sent = $save->create(SaleType::Quote, ['customer_id' => $customers[1]->id, 'issued_on' => $today, 'due_on' => now()->addDays(15)->toDateString(),
            'lines' => [$line('Eau minérale 1,5 L', 20, 2400, 18, 5), $line('Jus de bissap 1 L', 12, 1000)]]);
        $status->send($sent);

        // Commande livrée en partie
        $order = $save->create(SaleType::Order, ['customer_id' => $customers[0]->id, 'issued_on' => $today, 'warehouse_id' => $warehouse->id,
            'customer_reference' => 'BC-2026-118', 'lines' => [$line('Sucre en poudre 1 kg', 50, 700), $line('Savon de Marseille', 30, 500)]]);
        $status->confirm($order);
        app(DeliverOrder::class)->deliver($order, $warehouse, [$order->lines()->first()->id => 50], ['delivered_on' => $today, 'carrier' => 'Modou (tricycle)']);

        // Commande confirmée, à livrer
        $toDeliver = $save->create(SaleType::Order, ['customer_id' => $customers[3]->id, 'issued_on' => $today,
            'lines' => [$line('Riz parfumé 25 kg', 2, 15000), $line('Livraison à domicile', 1, 2000, 0)]]);
        $status->confirm($toDeliver);

        $this->command?->info('Clients, fournisseurs, devis et commandes de démonstration créés.');
    }
}
