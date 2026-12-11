@extends('layouts.app')

@section('title', 'Rapports')

@section('content')
    <x-page-header title="Rapports" subtitle="Analyse de l'activité : chaque rapport se filtre par période et s'exporte vers Excel." />

    @include('reports._tabs')

    <div class="report-grid">
        @php
            $cards = [
                ['sales', 'reports.sales', '📊 Ventes', 'Chiffre d\'affaires par client, par produit ou par mois.'],
                ['sales', 'reports.margins', '💹 Marges', 'Marge brute par produit (CA HT − coût d\'achat).'],
                ['purchases', 'reports.purchases', '🛒 Achats', 'Achats par fournisseur ou par mois, restes à payer.'],
                ['sales', 'reports.aging', '⏳ Balance âgée clients', 'Créances non échues et en retard (30, 60, 90 jours et plus).'],
                ['stock', 'reports.stock', '📦 Valorisation du stock', 'Valeur du stock au prix d\'achat et de vente, par catégorie et dépôt.'],
                ['finance', 'reports.cash-flow', '💰 Flux de trésorerie', 'Encaissements et décaissements par mois, dépenses par catégorie.'],
                ['accounting', 'reports.income-statement', '📒 Compte de résultat', 'Produits et charges issus de la comptabilité, résultat de la période.'],
            ];
        @endphp
        @foreach ($cards as [$module, $route, $title, $text])
            @if ($available[$module])
                <a href="{{ route($route) }}" class="card report-card"><h3>{{ $title }}</h3><p>{{ $text }}</p></a>
            @endif
        @endforeach
        @if ($available['purchases'])
            <a href="{{ route('reports.aging', ['side' => 'suppliers']) }}" class="card report-card"><h3>⏳ Balance âgée fournisseurs</h3><p>Dettes fournisseurs par ancienneté.</p></a>
        @endif
    </div>
@endsection
