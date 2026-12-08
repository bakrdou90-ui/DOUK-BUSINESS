@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <x-page-header :title="$product->name" :subtitle="'Référence '.$product->sku.($product->barcode ? ' · Code-barres '.$product->barcode : '')">
        @can('stock.manage')
            @if ($product->track_stock)
                <a href="{{ route('stock.movements.create', ['product' => $product->id]) }}" class="btn btn-primary">Mouvement de stock</a>
                <a href="{{ route('stock.transfer.create', ['product' => $product->id]) }}" class="btn btn-light">Transfert</a>
            @endif
        @endcan
        @can('products.manage')
            <a href="{{ route('products.edit', $product) }}" class="btn btn-light">Modifier</a>
        @endcan
    </x-page-header>

    <section class="grid grid-4">
        <article class="card stat">
            <span class="stat-label">Stock total</span>
            <strong @class(['stat-value', 'stock-low' => $product->isLowStock()])>{{ $product->track_stock ? App\Support\Format::quantity($product->stockTotal()).' '.$product->unit : '—' }}</strong>
            <span class="stat-note">Seuil d'alerte : {{ App\Support\Format::quantity($product->min_stock) }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Prix de vente</span>
            <strong class="stat-value">{{ App\Support\Format::money($product->sale_price) }}</strong>
            <span class="stat-note">TVA {{ App\Support\Format::number($product->tax_rate, 2) }} %</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Prix d'achat</span>
            <strong class="stat-value">{{ App\Support\Format::money($product->purchase_price) }}</strong>
            @php($margin = (float) $product->sale_price - (float) $product->purchase_price)
            <span class="stat-note">Marge : {{ App\Support\Format::money($margin) }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Valeur du stock (achat)</span>
            <strong class="stat-value">{{ App\Support\Format::money($product->stockTotal() * (float) $product->purchase_price) }}</strong>
            <span class="stat-note">{{ $product->category?->name ?? 'Sans catégorie' }}</span>
        </article>
    </section>

    <div class="grid grid-2">
        <section class="card">
            <h3 class="card-title">Stock par dépôt</h3>
            <table class="table table-stack">
                <thead><tr><th>Dépôt</th><th class="text-right">Quantité</th></tr></thead>
                <tbody>
                    @forelse ($product->stockLevels as $level)
                        <tr><td>{{ $level->warehouse->name }}</td><td class="text-right">{{ App\Support\Format::quantity($level->quantity) }} {{ $product->unit }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="empty">Aucun stock enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="card">
            <h3 class="card-title">Détails</h3>
            <dl class="details">
                <dt>Type</dt><dd>{{ $product->type->label() }}</dd>
                <dt>Unité</dt><dd>{{ $product->unit }}</dd>
                <dt>Suivi du stock</dt><dd>{{ $product->track_stock ? 'Oui' : 'Non' }}</dd>
                <dt>État</dt><dd>{{ $product->is_active ? 'Actif' : 'Désactivé' }}</dd>
                @if ($product->description)<dt>Description</dt><dd>{{ $product->description }}</dd>@endif
            </dl>
        </section>
    </div>

    <section class="card">
        <div class="card-header">
            <h3 class="card-title">Derniers mouvements</h3>
            <a href="{{ route('stock.movements.index', ['product' => $product->id]) }}" class="link-small">Tout l'historique →</a>
        </div>
        @include('inventory.movements._table', ['movements' => $movements, 'showProduct' => false])
    </section>

    @can('products.manage')
        <form method="POST" action="{{ route('products.destroy', $product) }}" class="danger-zone" data-confirm="Archiver ce produit ? Son historique restera consultable.">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger-light btn-sm">Archiver le produit</button>
        </form>
    @endcan
@endsection
