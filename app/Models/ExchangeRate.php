<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * Taux de change : valeur d'une unité de devise en monnaie de l'entreprise, à partir d'une date.
 */
class ExchangeRate extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $fillable = ['currency', 'rate', 'valid_on'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:6', 'valid_on' => 'date'];
    }

    public function auditLabel(): string
    {
        return $this->currency.' au '.$this->valid_on?->format('d/m/Y');
    }

    /** Dernier taux connu à la date donnée (null si aucun). */
    public static function rateFor(string $currency, string $date): ?float
    {
        $rate = static::where('currency', $currency)->whereDate('valid_on', '<=', $date)->latest('valid_on')->value('rate');

        return $rate !== null ? (float) $rate : null;
    }
}
