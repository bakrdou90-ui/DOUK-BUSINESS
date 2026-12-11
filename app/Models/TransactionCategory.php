<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie de recette (in) ou de dépense (out) pour les opérations hors factures.
 */
class TransactionCategory extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'direction', 'ledger_code', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeDirection(Builder $query, string $direction): void
    {
        $query->where('direction', $direction);
    }

    public function auditLabel(): string
    {
        return $this->name;
    }
}
