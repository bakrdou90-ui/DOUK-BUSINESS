<?php

namespace App\Enums;

/**
 * Commande fournisseur : brouillon → confirmée (envoyée au fournisseur) → reçue en partie → reçue ; annulable tant que rien n'est reçu.
 */
enum PurchaseStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Confirmed => 'Confirmée',
            self::PartiallyReceived => 'Reçue en partie',
            self::Received => 'Reçue',
            self::Cancelled => 'Annulée',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Draft => 'pill-muted',
            self::Confirmed => 'pill-info',
            self::PartiallyReceived => 'pill-warning',
            self::Received => 'pill-success',
            self::Cancelled => 'pill-danger',
        };
    }
}
