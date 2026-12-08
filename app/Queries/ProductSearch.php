<?php

namespace App\Queries;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Recherche de produits partagée par le web et l'API.
 */
class ProductSearch
{
    /** Colonnes triables (liste blanche). */
    public const SORTABLE = ['name' => 'name', 'sku' => 'sku', 'sale_price' => 'sale_price', 'stock' => 'stock_total'];

    /**
     * @param  array{q?: string|null, category?: int|string|null, filter?: string|null, sort?: string|null, dir?: string|null}  $filters
     */
    public function apply(array $filters): Builder
    {
        $term = trim((string) ($filters['q'] ?? ''));
        $filter = $filters['filter'] ?? null;

        return Product::query()
            ->with('category')
            ->withStockTotal()
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('barcode', $term)))
            ->when(! empty($filters['category']), fn (Builder $q) => $q->where('category_id', (int) $filters['category']))
            ->when($filter === 'low', fn (Builder $q) => $q->lowStock())
            ->when($filter === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->when(! in_array($filter, ['inactive', 'all'], true), fn (Builder $q) => $q->where('is_active', true))
            ->tap(function (Builder $q) use ($filters) {
                $sort = self::SORTABLE[$filters['sort'] ?? 'name'] ?? 'name';
                $q->orderBy($sort, ($filters['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc')->orderBy('id');
            });
    }
}
