<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Compte du plan comptable (SYSCOHADA) de l'entreprise.
 */
class LedgerAccount extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['code', 'name', 'class', 'is_active'];

    protected function casts(): array
    {
        return ['class' => 'integer', 'is_active' => 'boolean'];
    }

    public function auditLabel(): string
    {
        return $this->code.' '.$this->name;
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function label(): string
    {
        return $this->code.' — '.$this->name;
    }
}
