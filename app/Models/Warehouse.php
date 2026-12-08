<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $attributes = [
        'is_default' => false,
        'is_active' => true,
    ];

    protected $fillable = ['company_id', 'name', 'code', 'address', 'is_default', 'is_active'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Un seul dépôt par défaut par entreprise.
        static::saved(function (Warehouse $warehouse) {
            if ($warehouse->is_default) {
                static::withoutGlobalScope('company')
                    ->where('company_id', $warehouse->company_id)
                    ->whereKeyNot($warehouse->id)
                    ->update(['is_default' => false]);
            }
        });
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }
}
