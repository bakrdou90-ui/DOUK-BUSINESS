<?php

namespace App\Enums;

/**
 * Cycle de vie des documents de vente.
 *
 * Devis    : brouillon → envoyé → accepté (→ transformé en commande) / refusé ; annulable tant qu'il n'est pas transformé.
 * Commande : brouillon → confirmée → partiellement livrée → livrée ; annulable tant que rien n'est livré.
 */
enum SaleStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Refused = 'refused';
    case Converted = 'converted';
    case Confirmed = 'confirmed';
    case PartiallyDelivered = 'partially_delivered';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Sent => 'Envoyé',
            self::Accepted => 'Accepté',
            self::Refused => 'Refusé',
            self::Converted => 'Transformé en commande',
            self::Confirmed => 'Confirmée',
            self::PartiallyDelivered => 'Livrée en partie',
            self::Delivered => 'Livrée',
            self::Cancelled => 'Annulé',
        };
    }

    /** Classe CSS de la pastille. */
    public function pill(): string
    {
        return match ($this) {
            self::Draft => 'pill-muted',
            self::Sent, self::Confirmed => 'pill-info',
            self::Accepted, self::Converted, self::Delivered => 'pill-success',
            self::PartiallyDelivered => 'pill-warning',
            self::Refused, self::Cancelled => 'pill-danger',
        };
    }

    /** @return list<self> */
    public static function for(SaleType $type): array
    {
        return $type === SaleType::Quote
            ? [self::Draft, self::Sent, self::Accepted, self::Refused, self::Converted, self::Cancelled]
            : [self::Draft, self::Confirmed, self::PartiallyDelivered, self::Delivered, self::Cancelled];
    }
}
