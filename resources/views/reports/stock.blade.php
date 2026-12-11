@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Valorisation du stock')

@section('content')
    <x-page-header title="Valorisation du stock" subtitle="Quantités en stock valorisées au prix d'achat et au prix de vente actuels.">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-light">⬇ Exporter</a>
    </x-page-header>

    @include('reports._tabs')

    <section class="grid grid-3">
        <article class="card stat"><span class="stat-label">Valeur au prix d'achat</span><strong class="stat-value">{{ $money($rows->sum('value')) }}</strong></article>
        <article class="card stat"><span class="stat-label">Valeur au prix de vente</span><strong class="stat-value">{{ $money($rows->sum('sale_value')) }}</strong></article>
        <article class="card stat"><span class="stat-label">Marge potentielle</span><strong class="stat-value">{{ $money($rows->sum('sale_value') - $rows->sum('value')) }}</strong></article>
    </section>

    <div class="grid grid-sidebar">
        <section class="card">
            <form method="GET" class="search-bar">
                <select name="warehouse" class="input input-auto" aria-label="Dépôt" data-autosubmit>
                    <option value="">Tous les dépôts</option>
                    @foreach ($warehouses as $id => $name)
                        <option value="{{ $id }}" @selected($warehouseId === $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </form>
            <div class="table-wrapper">
                <table class="table table-stack">
                    <thead><tr><th>Produit</th><th class="text-right">Quantité</th><th class="text-right">Prix d'achat</th><th class="text-right">Valeur</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td><a href="{{ route('products.show', $row->id) }}">{{ $row->name }}</a><br><small class="text-muted">{{ $row->sku }} · {{ $row->category }}</small></td>
                                <td @class(['text-right', 'stock-low' => $row->quantity < 0])>{{ App\Support\Format::quantity($row->quantity) }}</td>
                                <td class="text-right nowrap">{{ $money($row->cost) }}</td>
                                <td class="text-right nowrap"><strong>{{ $money($row->value) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">Aucun produit en stock.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="card">
            <h3 class="card-title">Par catégorie</h3>
            @php($max = max(1, $byCategory->max() ?? 1))
            <table class="table">
                <tbody>
                    @foreach ($byCategory as $category => $value)
                        <tr>
                            <td>{{ $category }}<svg width="100%" height="8" class="block" aria-hidden="true"><rect width="{{ max(1, round(100 * max(0, $value) / $max)) }}%" height="8" rx="4" class="chart-bar series-1"></rect></svg></td>
                            <td class="text-right nowrap">{{ $money($value) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
@endsection
