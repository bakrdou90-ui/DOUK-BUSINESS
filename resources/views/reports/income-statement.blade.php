@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Compte de résultat')

@section('content')
    <x-page-header title="Compte de résultat simplifié" subtitle="Produits (classe 7) et charges (classe 6) enregistrés en comptabilité sur la période." />

    @include('reports._tabs')

    <section class="grid grid-3">
        <article class="card stat"><span class="stat-label">Produits</span><strong class="stat-value amount-in">{{ $money($total_income) }}</strong></article>
        <article class="card stat"><span class="stat-label">Charges</span><strong class="stat-value amount-out">{{ $money($total_expenses) }}</strong></article>
        <article class="card stat"><span class="stat-label">{{ $result >= 0 ? 'Bénéfice' : 'Perte' }}</span><strong @class(['stat-value', 'result-positive' => $result >= 0, 'result-negative' => $result < 0])>{{ $money($result) }}</strong></article>
    </section>

    <section class="card">
        @include('reports._filters')
        <div class="grid grid-2">
            @foreach (['Produits' => $income, 'Charges' => $expenses] as $title => $lines)
                <div>
                    <h3 class="card-title">{{ $title }}</h3>
                    <table class="table">
                        <tbody>
                            @forelse ($lines as $line)
                                <tr>
                                    <td><a href="{{ route('accounting.ledger', ['account' => $line->id, 'from' => $from, 'to' => $to]) }}"><code>{{ $line->code }}</code></a> {{ $line->name }}</td>
                                    <td class="text-right nowrap">{{ $money($line->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td class="empty">Aucun montant.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr><th>Total {{ mb_strtolower($title) }}</th><th class="text-right nowrap">{{ $money($lines->sum('amount')) }}</th></tr></tfoot>
                    </table>
                </div>
            @endforeach
        </div>
        <p class="field-hint">Résultat avant impôt, hors écritures d'inventaire (amortissements, variations de stock) à saisir en opérations diverses.</p>
    </section>
@endsection
