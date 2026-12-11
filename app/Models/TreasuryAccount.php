<?php

namespace App\Models;

use App\Enums\TreasuryAccountType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Caisse, compte bancaire ou compte mobile money. Solde = solde d'ouverture + opérations validées.
 */
class TreasuryAccount extends Model
{
    use BelongsToCompany, RecordsActivity;

    public const DEFAULT_CATEGORIES = [
        'in' => ['Apport en capital', 'Remboursement reçu', 'Recette diverse'],
        'out' => ['Loyer', 'Électricité et eau', 'Téléphone et internet', 'Transport et carburant', 'Fournitures de bureau',
            'Salaires et avances', 'Impôts et taxes', 'Frais bancaires', 'Entretien et réparations', 'Dépense diverse'],
    ];

    protected $attributes = ['opening_balance' => 0, 'is_default' => false, 'is_active' => true];

    protected $fillable = [
        'name', 'type', 'currency', 'bank_name', 'account_number', 'opening_balance', 'opened_on', 'is_default', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => TreasuryAccountType::class,
            'opening_balance' => 'decimal:2',
            'opened_on' => 'date',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (TreasuryAccount $account) {
            if ($account->is_default) {
                static::withoutGlobalScope('company')->where('company_id', $account->company_id)
                    ->whereKeyNot($account->id)->update(['is_default' => false]);
            }
        });
    }

    public function auditLabel(): string
    {
        return $this->name;
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Solde à une date (incluse), dans la devise du compte. */
    public function balance(?string $date = null): float
    {
        $movements = $this->payments()->where('status', Payment::STATUS_VALIDATED)
            ->when($date, fn ($q) => $q->whereDate('paid_on', '<=', $date))
            ->selectRaw("coalesce(sum(case when kind in ('customer_payment','income','transfer_in') then amount else -amount end), 0) as total")
            ->value('total');

        return round((float) $this->opening_balance + (float) $movements, 2);
    }

    public function label(): string
    {
        return $this->name.' ('.$this->currency.')';
    }
}
