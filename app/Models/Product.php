<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    /** Valeurs par défaut identiques à celles de la base. */
    protected $attributes = [
        'type' => 'product',
        'unit' => 'unité',
        'purchase_price' => 0,
        'sale_price' => 0,
        'tax_rate' => 0,
        'min_stock' => 0,
        'track_stock' => true,
        'is_active' => true,
    ];

    protected $fillable = [
        'category_id', 'type', 'sku', 'barcode', 'name', 'description', 'unit',
        'purchase_price', 'sale_price', 'tax_rate', 'min_stock', 'track_stock', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'purchase_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'min_stock' => 'decimal:3',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (blank($product->sku)) {
                $product->sku = static::nextSku($product->company_id);
            }
            if ($product->type === ProductType::Service) {
                $product->track_stock = false;
            }
        });
    }

    public static function nextSku(int $companyId): string
    {
        $count = static::withoutGlobalScope('company')->withTrashed()->where('company_id', $companyId)->count();

        do {
            $sku = 'PRD-'.str_pad((string) ++$count, 5, '0', STR_PAD_LEFT);
        } while (static::withoutGlobalScope('company')->withTrashed()->where('company_id', $companyId)->where('sku', $sku)->exists());

        return $sku;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Ajoute la colonne « stock_total » (somme de tous les dépôts). */
    public function scopeWithStockTotal(Builder $query): void
    {
        $query->withSum('stockLevels as stock_total', 'quantity');
    }

    /** Produits suivis en stock dont la quantité totale est au niveau du seuil d'alerte ou en dessous. */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('track_stock', true)
            ->where('is_active', true)
            ->whereRaw('COALESCE((SELECT SUM(quantity) FROM stock_levels WHERE stock_levels.product_id = products.id), 0) <= products.min_stock');
    }

    public function stockTotal(): float
    {
        return (float) ($this->stock_total ?? $this->stockLevels()->sum('quantity'));
    }

    public function isLowStock(): bool
    {
        return $this->track_stock && $this->stockTotal() <= (float) $this->min_stock;
    }
}
