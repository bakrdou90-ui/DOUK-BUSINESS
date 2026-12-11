@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Rapport des achats')

@section('content')
    <x-page-header title="Achats" subtitle="Factures fournisseurs enregistrées (hors brouillons et annulées)." />

    @include('reports._tabs')

    <section class="grid grid-3">
        <article class="card stat"><span class="stat-label">Achats HT</span><strong class="stat-value">{{ $money($rows->sum('revenue')) }}</strong></article>
        <article class="card stat"><span class="stat-label">TVA récupérable</span><strong class="stat-value">{{ $money($rows->sum('tax')) }}</strong></article>
        <article class="card stat"><span class="stat-label">Reste à payer</span><strong class="stat-value amount-out">{{ $money($rows->sum('due')) }}</strong></article>
    </section>

    <section class="card">
        <nav class="presets" aria-label="Regroupement">
            @foreach (['supplier' => 'Par fournisseur', 'month' => 'Par mois'] as $key => $text)
                <a href="{{ request()->fullUrlWithQuery(['by' => $key]) }}" @class(['btn btn-sm', 'btn-primary' => $by === $key, 'btn-light' => $by !== $key])>{{ $text }}</a>
            @endforeach
        </nav>
        @include('reports._filters', ['extra' => ['by' => $by]])
        @if ($by === 'month' && $rows->count() > 1)
            <x-bar-chart :labels="$rows->pluck('short')->all()" :series="[['name' => 'Achats HT', 'values' => $rows->pluck('revenue')->all()]]" title="Achats par mois" />
        @endif
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>{{ $by === 'month' ? 'Mois' : 'Fournisseur' }}</th><th class="text-right">Factures</th><th class="text-right">HT</th><th class="text-right">TVA</th><th class="text-right">TTC</th><th class="text-right">Reste à payer</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>@if ($by === 'supplier')<a href="{{ route('suppliers.show', $row->key) }}">{{ $row->label }}</a>@else{{ $row->label }}@endif</td>
                            <td class="text-right">{{ $row->count }}</td>
                            <td class="text-right nowrap">{{ $money($row->revenue) }}</td>
                            <td class="text-right nowrap">{{ $money($row->tax) }}</td>
                            <td class="text-right nowrap">{{ $money($row->total) }}</td>
                            <td class="text-right nowrap">{{ $row->due > 0 ? $money($row->due) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun achat facturé sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
