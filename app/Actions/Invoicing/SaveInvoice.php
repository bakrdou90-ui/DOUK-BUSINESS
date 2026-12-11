<?php

namespace App\Actions\Invoicing;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\PurchaseStatus;
use App\Enums\SaleStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Supplier;
use App\Services\DocumentLines;
use Illuminate\Support\Facades\DB;

/**
 * Brouillons de factures (clients ou fournisseurs) : saisie directe, depuis une commande client
 * ou depuis une commande fournisseur. Le numéro n'est attribué qu'à l'émission (IssueInvoice).
 */
class SaveInvoice
{
    public function __construct(private readonly DocumentLines $lines) {}

    public function create(InvoiceKind $kind, array $data): Invoice
    {
        return DB::transaction(function () use ($kind, $data) {
            $this->assertPartnerIsActive($kind, $data);

            $invoice = Invoice::create([...$this->header($kind, $data), 'kind' => $kind, 'status' => InvoiceStatus::Draft, 'user_id' => auth()->id()]);
            $this->lines->sync($invoice, $data['lines']);

            return $invoice;
        });
    }

    public function update(Invoice $invoice, array $data): Invoice
    {
        $this->assertDraft($invoice);

        return DB::transaction(function () use ($invoice, $data) {
            $partner = $invoice->kind->isPurchase() ? 'supplier_id' : 'customer_id';
            if ((int) $data[$partner] !== (int) $invoice->{$partner}) {
                $this->assertPartnerIsActive($invoice->kind, $data);
            }
            $header = $this->header($invoice->kind, $data);
            if ($invoice->sale_id) {
                unset($header['warehouse_id']); // le stock d'une facture de commande sort par les livraisons
            }
            $invoice->fill($header)->save();
            $this->lines->sync($invoice, $data['lines']);

            return $invoice;
        });
    }

    public function delete(Invoice $invoice): void
    {
        $this->assertDraft($invoice);

        DB::transaction(function () use ($invoice) {
            $invoice->lines()->delete();
            $invoice->delete();
        });
    }

    /** Facture client reprenant les lignes d'une commande (une seule facture active par commande). */
    public function fromOrder(Sale $order): Invoice
    {
        if (! $order->isOrder() || ! in_array($order->status, [SaleStatus::Confirmed, SaleStatus::PartiallyDelivered, SaleStatus::Delivered], true)) {
            throw new BusinessRuleException('Seule une commande confirmée peut être facturée.');
        }

        return DB::transaction(function () use ($order) {
            Sale::whereKey($order->id)->lockForUpdate()->first();
            if ($existing = Invoice::where('sale_id', $order->id)->where('status', '!=', InvoiceStatus::Cancelled)->first()) {
                throw new BusinessRuleException("Cette commande est déjà facturée ({$existing->displayNumber()}).");
            }

            $invoice = Invoice::create([
                'kind' => InvoiceKind::Customer,
                'customer_id' => $order->customer_id,
                'sale_id' => $order->id,
                'user_id' => auth()->id(),
                'issued_on' => now()->toDateString(),
                'reference' => $order->customer_reference,
                'notes' => $order->notes,
            ]);
            $this->lines->sync($invoice, DocumentLines::copyable($order->loadMissing('lines')));

            return $invoice;
        });
    }

    /** Facture fournisseur reprenant les lignes d'une commande fournisseur (à compléter avec le n° du fournisseur). */
    public function fromPurchaseOrder(PurchaseOrder $order, ?string $reference = null): Invoice
    {
        if (in_array($order->status, [PurchaseStatus::Draft, PurchaseStatus::Cancelled], true)) {
            throw new BusinessRuleException('Seule une commande fournisseur confirmée peut être facturée.');
        }

        return DB::transaction(function () use ($order, $reference) {
            PurchaseOrder::whereKey($order->id)->lockForUpdate()->first();
            if ($existing = Invoice::where('purchase_order_id', $order->id)->where('status', '!=', InvoiceStatus::Cancelled)->first()) {
                throw new BusinessRuleException("Cette commande a déjà une facture fournisseur ({$existing->displayNumber()}).");
            }

            $invoice = Invoice::create([
                'kind' => InvoiceKind::Supplier,
                'supplier_id' => $order->supplier_id,
                'purchase_order_id' => $order->id,
                'user_id' => auth()->id(),
                'issued_on' => now()->toDateString(),
                'reference' => $reference ?? $order->supplier_reference,
            ]);
            $this->lines->sync($invoice, DocumentLines::copyable($order->loadMissing('lines')));

            return $invoice;
        });
    }

    private function header(InvoiceKind $kind, array $data): array
    {
        $partner = $kind->isPurchase()
            ? ['supplier_id' => $data['supplier_id']]
            : ['customer_id' => $data['customer_id'], 'warehouse_id' => $data['warehouse_id'] ?? null];

        return [
            ...$partner,
            'issued_on' => $data['issued_on'],
            'due_on' => $data['due_on'] ?? null,
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function assertDraft(Invoice $invoice): void
    {
        if (! $invoice->isDraft()) {
            throw new BusinessRuleException('Une facture émise ne peut plus être modifiée ni supprimée : annulez-la par un avoir.');
        }
    }

    private function assertPartnerIsActive(InvoiceKind $kind, array $data): void
    {
        $active = $kind->isPurchase()
            ? Supplier::whereKey($data['supplier_id'])->where('is_active', true)->exists()
            : Customer::whereKey($data['customer_id'])->where('is_active', true)->exists();

        if (! $active) {
            throw new BusinessRuleException($kind->isPurchase() ? 'Ce fournisseur est désactivé.' : 'Ce client est désactivé.',
                $kind->isPurchase() ? 'supplier_id' : 'customer_id');
        }
    }
}
