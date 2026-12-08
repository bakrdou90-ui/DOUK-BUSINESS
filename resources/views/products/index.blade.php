@extends('layouts.app')

@section('title', 'Produits')

@section('content')
    <x-page-header title="Produits et services" subtitle="Catalogue de {{ $currentCompany->name }}.">
        <a href="{{ route('products.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', App\Models\Product::class)
            <a href="{{ route('products.import') }}" class="btn btn-light">⬆ Importer</a>
            <a href="{{ route('products.create') }}" class="btn btn-primary">+ Nouveau produit</a>
        @endcan
    </x-page-header>

    <section class="card">
        <x-search placeholder="Nom, référence ou code-barres…">
            <select name="category" class="input input-auto" aria-label="Catégorie">
                <option value="">Toutes les catégories</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" @selected(request('category') == $id)>{{ $name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}">
            <select name="filter" class="input input-auto" aria-label="Filtre">
                <option value="">Actifs</option>
                <option value="low" @selected(request('filter') === 'low')>Stock bas</option>
                <option value="inactive" @selected(request('filter') === 'inactive')>Désactivés</option>
                <option value="all" @selected(request('filter') === 'all')>Tous</option>
            </select>
            <x-per-page />
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead>
                    <tr>
                        <th><x-sort-link column="sku" label="Référence" /></th>
                        <th><x-sort-link column="name" label="Produit" default /></th>
                        <th>Catégorie</th>
                        <th class="text-right"><x-sort-link column="sale_price" label="Prix de vente" /></th>
                        <th class="text-right"><x-sort-link column="stock" label="Stock" /></th>
                        <th>État</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td><code>{{ $product->sku }}</code></td>
                            <td><a href="{{ route('products.show', $product) }}"><strong>{{ $product->name }}</strong></a>
                                @if ($product->type === App\Enums\ProductType::Service)<span class="pill pill-info">Service</span>@endif
                            </td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td class="text-right">{{ App\Support\Format::money($product->sale_price) }}</td>
                            <td class="text-right">
                                @if ($product->track_stock)
                                    <span @class(['stock-low' => $product->isLowStock()])>{{ App\Support\Format::quantity($product->stock_total) }} {{ $product->unit }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if (! $product->is_active)
                                    <span class="pill pill-muted">Désactivé</span>
                                @elseif ($product->isLowStock())
                                    <span class="pill pill-warning">Stock bas</span>
                                @else
                                    <span class="pill pill-success">OK</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun produit trouvé.
                            @can('products.manage')<a href="{{ route('products.create') }}">Créer le premier produit</a>@endcan
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $products->links() }}
    </section>
@endsection
