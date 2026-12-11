<?php

namespace App\Actions\Sales;

use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Exceptions\BusinessRuleException;
use App\Models\Sale;
use App\Support\Format;
use Illuminate\Support\Facades\DB;

/**
 * Changements d'état des devis et commandes, avec leurs règles.
 */
class ChangeSaleStatus
{
    public function __construct(private readonly SaveSale $saveSale) {}

    /** Devis : marqué comme envoyé au client. */
    public function send(Sale $quote): Sale
    {
        $this->expect($quote, SaleType::Quote, [SaleStatus::Draft]);

        return $this->set($quote, SaleStatus::Sent);
    }

    public function accept(Sale $quote): Sale
    {
        $this->expect($quote, SaleType::Quote, [SaleStatus::Draft, SaleStatus::Sent]);

        return $this->set($quote, SaleStatus::Accepted);
    }

    public function refuse(Sale $quote): Sale
    {
        $this->expect($quote, SaleType::Quote, [SaleStatus::Draft, SaleStatus::Sent, SaleStatus::Accepted]);

        return $this->set($quote, SaleStatus::Refused);
    }

    /**
     * Transforme un devis en commande client (brouillon) ; le devis passe à « transformé ».
     */
    public function convert(Sale $quote): Sale
    {
        $this->expect($quote, SaleType::Quote, [SaleStatus::Draft, SaleStatus::Sent, SaleStatus::Accepted]);

        if ($quote->lines()->doesntExist()) {
            throw new BusinessRuleException('Ce devis n\'a aucune ligne.');
        }

        return DB::transaction(function () use ($quote) {
            $order = $this->saveSale->copy($quote->load('lines'), SaleType::Order);
            $this->set($quote, SaleStatus::Converted);

            return $order;
        });
    }

    /** Commande : confirmée, elle devient livrable et n'est plus modifiable. */
    public function confirm(Sale $order): Sale
    {
        $this->expect($order, SaleType::Order, [SaleStatus::Draft]);

        if ($order->lines()->doesntExist()) {
            throw new BusinessRuleException('Ajoutez au moins une ligne avant de confirmer la commande.');
        }

        $customer = $order->customer;
        if ($customer && (float) $customer->credit_limit > 0) {
            $exposure = $customer->balance() + (float) $order->total;
            if ($exposure > (float) $customer->credit_limit + 0.009) {
                throw new BusinessRuleException(sprintf(
                    'Plafond de crédit dépassé pour %s : %s dus + %s de commande > plafond de %s. Encaissez un règlement ou relevez le plafond.',
                    $customer->name, Format::money($customer->balance()), Format::money($order->total), Format::money($customer->credit_limit)
                ));
            }
        }

        $order->confirmed_at = now();

        return $this->set($order, SaleStatus::Confirmed);
    }

    public function cancel(Sale $sale): Sale
    {
        $allowed = $sale->isQuote()
            ? [SaleStatus::Draft, SaleStatus::Sent, SaleStatus::Accepted, SaleStatus::Refused]
            : [SaleStatus::Draft, SaleStatus::Confirmed];
        $this->expect($sale, $sale->type, $allowed);

        if ($sale->deliveries()->where('status', 'validated')->exists()) {
            throw new BusinessRuleException('Cette commande a des livraisons : annulez-les d\'abord.');
        }

        $sale->cancelled_at = now();

        return $this->set($sale, SaleStatus::Cancelled);
    }

    /**
     * Recalcule l'état de livraison d'une commande à partir de ses lignes.
     */
    public function refreshDeliveryStatus(Sale $order): Sale
    {
        $lines = $order->lines()->get();
        $delivered = $lines->sum(fn ($l) => (float) $l->delivered_quantity);
        $remaining = $lines->sum(fn ($l) => $l->remainingQuantity());

        $status = match (true) {
            $delivered <= 0 => SaleStatus::Confirmed,
            $remaining <= 0 => SaleStatus::Delivered,
            default => SaleStatus::PartiallyDelivered,
        };

        return $order->status === $status ? $order : $this->set($order, $status);
    }

    /**
     * @param  list<SaleStatus>  $statuses
     */
    private function expect(Sale $sale, SaleType $type, array $statuses): void
    {
        if ($sale->type !== $type) {
            throw new BusinessRuleException("Action impossible sur un document de type « {$sale->type->label()} ».");
        }
        if (! in_array($sale->status, $statuses, true)) {
            throw new BusinessRuleException("Action impossible : le document est « {$sale->status->label()} ».");
        }
    }

    private function set(Sale $sale, SaleStatus $status): Sale
    {
        $sale->status = $status;
        $sale->save();

        return $sale;
    }
}
