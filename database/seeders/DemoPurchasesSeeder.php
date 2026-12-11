<?php

namespace Database\Seeders;

use App\Actions\Invoicing\IssueInvoice;
use App\Actions\Invoicing\SaveInvoice;
use App\Actions\Purchases\ReceivePurchaseOrder;
use App\Actions\Purchases\SavePurchaseOrder;
use App\Enums\InvoiceKind;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\CurrentCompany;
use Illuminate\Database\Seeder;

/**
 * Achats et factures de démonstration (phase 5) pour « Douk Démo ».
 * N'agit que si l'entreprise de démonstration existe et n'a encore ni commande fournisseur ni facture.
 */
class DemoPurchasesSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('slug', 'douk-demo')->first();
        if (! $company) {
            return;
        }
        app(CurrentCompany::class)->set($company);

        if (PurchaseOrder::exists() || Invoice::exists() || ! Supplier::exists()) {
            $this->command?->info('Les achats de démonstration existent déjà (ou les ventes de démonstration manquent).');

            return;
        }

        $products = Product::get()->keyBy('name');
        $line = fn (string $name, float $qty, ?float $price = null, float $tax = 18) => [
            'product_id' => $products->get($name)?->id, 'description' => $name, 'quantity' => $qty,
            'unit_price' => $price ?? (float) $products->get($name)?->purchase_price, 'tax_rate' => $tax,
        ];
        $warehouse = Warehouse::where('is_default', true)->first();
        $today = now()->toDateString();
        $orders = app(SavePurchaseOrder::class);
        $invoices = app(SaveInvoice::class);
        $issue = app(IssueInvoice::class);

        // Commande fournisseur reçue et facturée
        $mills = Supplier::orderBy('id')->first();
        $received = $orders->create(['supplier_id' => $mills->id, 'ordered_on' => $today, 'warehouse_id' => $warehouse->id,
            'lines' => array_values(array_filter([$line('Riz parfumé 25 kg', 20), $line('Sucre en poudre 1 kg', 100)], fn ($l) => $l['product_id']))]);
        $orders->confirm($received);
        app(ReceivePurchaseOrder::class)->receive($received, $warehouse,
            $received->lines()->pluck('quantity', 'id')->all(), ['received_on' => $today, 'delivery_note' => 'BL-GMD-4471']);
        $supplierInvoice = $invoices->fromPurchaseOrder($received->fresh(), 'GMD-F-2026-0912');
        $issue($supplierInvoice);

        // Commande fournisseur confirmée, à réceptionner
        $drinks = Supplier::orderBy('id')->skip(1)->first() ?? $mills;
        $pending = $orders->create(['supplier_id' => $drinks->id, 'ordered_on' => $today, 'expected_on' => now()->addDays(7)->toDateString(),
            'lines' => array_values(array_filter([$line('Eau minérale 1,5 L', 120), $line('Jus de bissap 1 L', 48)], fn ($l) => $l['product_id']))]);
        $orders->confirm($pending);

        // Facture de la commande déjà livrée, et une vente comptoir en brouillon
        $order = Sale::ofType(SaleType::Order)->whereIn('status', [SaleStatus::PartiallyDelivered, SaleStatus::Delivered])->first();
        if ($order) {
            $issue($invoices->fromOrder($order));
        }
        $customer = Customer::orderBy('id')->skip(3)->first() ?? Customer::first();
        $invoices->create(InvoiceKind::Customer, ['customer_id' => $customer->id, 'issued_on' => $today,
            'lines' => [['description' => 'Livraison à domicile', 'quantity' => 1, 'unit_price' => 2000, 'tax_rate' => 0]]]);

        $this->command?->info('Commandes fournisseurs, réceptions et factures de démonstration créées.');
    }
}
