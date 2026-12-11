@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Flux de trésorerie')

@section('content')
    <x-page-header title="Flux de trésorerie" subtitle="Encaissements et décaissements de tous les comptes (hors virements internes), en monnaie de l'entreprise." />

    @include('reports._tabs')

    <section class="grid grid-3">
        <article class="card stat"><span class="stat-label">Encaissements</span><strong class="stat-value amount-in">{{ $money($rows->sum('in')) }}</strong></article>
        <article class="card stat"><span class="stat-label">Décaissements</span><strong class="stat-value amount-out">{{ $money($rows->sum('out')) }}</strong></article>
        <article class="card stat"><span class="stat-label">Variation de trésorerie</span><strong @class(['stat-value', 'result-positive' => $rows->sum('net') >= 0, 'result-negative' => $rows->sum('net') < 0])>{{ $money($rows->sum('net')) }}</strong></article>
    </section>

    <section class="card">
        @include('reports._filters')
        <x-bar-chart :labels="$rows->pluck('short')->all()"
                     :series="[['name' => 'Encaissements', 'values' => $rows->pluck('in')->all()], ['name' => 'Décaissements', 'values' => $rows->pluck('out')->all()]]"
                     title="Encaissements et décaissements par mois" />
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Mois</th><th class="text-right">Encaissements</th><th class="text-right">Décaissements</th><th class="text-right">Solde du mois</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row->label }}</td>
                            <td class="text-right nowrap amount-in">{{ $money($row->in) }}</td>
                            <td class="text-right nowrap amount-out">{{ $money($row->out) }}</td>
                            <td @class(['text-right nowrap', 'result-negative' => $row->net < 0])><strong>{{ $money($row->net) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="card">
            <h3 class="card-title">Recettes et dépenses diverses par catégorie</h3>
            <table class="table table-stack">
                <thead><tr><th>Catégorie</th><th>Nature</th><th class="text-right">Montant</th></tr></thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr><td>{{ $category->category }}</td><td>{{ $category->direction === 'in' ? 'Recette' : 'Dépense' }}</td>
                            <td @class(['text-right nowrap', 'amount-in' => $category->direction === 'in', 'amount-out' => $category->direction !== 'in'])>{{ $money($category->amount) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
@endsection
