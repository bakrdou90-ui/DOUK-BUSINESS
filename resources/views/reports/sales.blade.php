@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Rapport des ventes')

@section('content')
    <x-page-header title="Ventes" subtitle="Factures clients émises moins avoirs, montants hors taxes." />

    @include('reports._tabs')

    <section class="grid grid-3">
        <article class="card stat"><span class="stat-label">Chiffre d'affaires HT</span><strong class="stat-value">{{ $money($rows->sum('revenue')) }}</strong></article>
        <article class="card stat"><span class="stat-label">TVA facturée</span><strong class="stat-value">{{ $money($rows->sum('tax')) }}</strong></article>
        <article class="card stat"><span class="stat-label">Chiffre d'affaires TTC</span><strong class="stat-value">{{ $money($rows->sum('revenue') + $rows->sum('tax')) }}</strong></article>
    </section>

    <section class="card">
        <nav class="presets" aria-label="Regroupement">
            @foreach (['customer' => 'Par client', 'product' => 'Par produit', 'month' => 'Par mois'] as $key => $text)
                <a href="{{ request()->fullUrlWithQuery(['by' => $key]) }}" @class(['btn btn-sm', 'btn-primary' => $by === $key, 'btn-light' => $by !== $key])>{{ $text }}</a>
            @endforeach
        </nav>
        @include('reports._filters', ['extra' => ['by' => $by]])

        @if ($by === 'month' && $rows->count() > 1)
            <x-bar-chart :labels="$rows->pluck('short')->all()" :series="[['name' => 'CA HT', 'values' => $rows->pluck('revenue')->all()]]" title="Chiffre d'affaires par mois" />
        @endif

        @php($max = max(1, $rows->max('revenue') ?? 1))
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>{{ ['customer' => 'Client', 'product' => 'Produit', 'month' => 'Mois'][$by] }}</th>@if ($by === 'product')<th class="text-right">Quantité</th>@endif<th class="text-right">Factures</th><th class="text-right">CA HT</th><th class="text-right">Part</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>
                                @if ($by === 'customer')<a href="{{ route('customers.show', $row->key) }}">{{ $row->label }}</a>
                                @elseif ($by === 'product' && $row->key)<a href="{{ route('products.show', $row->key) }}">{{ $row->label }}</a>
                                @else {{ $row->label }} @endif
                            </td>
                            @if ($by === 'product')<td class="text-right">{{ App\Support\Format::quantity($row->quantity) }}</td>@endif
                            <td class="text-right">{{ $row->count }}</td>
                            <td class="text-right nowrap">{{ $money($row->revenue) }}</td>
                            <td class="text-right">{{ $rows->sum('revenue') > 0 ? App\Support\Format::number($row->revenue / $rows->sum('revenue') * 100, 1).' %' : '' }}</td>
                            <td class="hide-mobile"><svg width="120" height="8" aria-hidden="true"><rect width="{{ max(1, round(120 * max(0, $row->revenue) / $max)) }}" height="8" rx="4" class="chart-bar series-1"></rect></svg></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune vente facturée sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
