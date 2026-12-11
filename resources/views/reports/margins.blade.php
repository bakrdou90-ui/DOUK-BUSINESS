@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Marges par produit')

@section('content')
    <x-page-header title="Marges par produit" subtitle="Marge brute = CA HT − quantité vendue × prix d'achat actuel du produit (estimation)." />

    @include('reports._tabs')

    @php($revenue = $rows->sum('revenue'))
    @php($margin = $rows->sum('margin'))
    <section class="grid grid-3">
        <article class="card stat"><span class="stat-label">CA HT des produits</span><strong class="stat-value">{{ $money($revenue) }}</strong></article>
        <article class="card stat"><span class="stat-label">Marge brute</span><strong @class(['stat-value', 'result-positive' => $margin >= 0, 'result-negative' => $margin < 0])>{{ $money($margin) }}</strong></article>
        <article class="card stat"><span class="stat-label">Taux de marge</span><strong class="stat-value">{{ $revenue > 0 ? App\Support\Format::number($margin / $revenue * 100, 1).' %' : '—' }}</strong></article>
    </section>

    <section class="card">
        @include('reports._filters')
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Produit</th><th class="text-right">Qté vendue</th><th class="text-right">CA HT</th><th class="text-right">Coût d'achat</th><th class="text-right">Marge</th><th class="text-right">Taux</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td><a href="{{ route('products.show', $row->id) }}">{{ $row->name }}</a><br><small class="text-muted">{{ $row->sku }}</small></td>
                            <td class="text-right">{{ App\Support\Format::quantity($row->quantity) }}</td>
                            <td class="text-right nowrap">{{ $money($row->revenue) }}</td>
                            <td class="text-right nowrap">{{ $money($row->cost) }}</td>
                            <td @class(['text-right nowrap', 'result-negative' => $row->margin < 0])><strong>{{ $money($row->margin) }}</strong></td>
                            <td class="text-right">{{ $row->rate !== null ? App\Support\Format::number($row->rate, 1).' %' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun produit vendu sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
