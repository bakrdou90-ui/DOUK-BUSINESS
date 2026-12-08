<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Adjustment = 'adjustment';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Entrée',
            self::Out => 'Sortie',
            self::Adjustment => 'Inventaire',
            self::TransferIn => 'Transfert reçu',
            self::TransferOut => 'Transfert envoyé',
        };
    }

    /** Types saisissables manuellement dans le formulaire de mouvement. */
    public static function manual(): array
    {
        return [self::In, self::Out, self::Adjustment];
    }
}
