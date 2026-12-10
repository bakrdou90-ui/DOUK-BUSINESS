@extends('layouts.app')

@section('title', $partner->name)

@section('content')
    <x-page-header :title="$partner->name" :subtitle="'Code '.$partner->code.($partner->is_active ? '' : ' · Désactivé')">
        @if ($labels['route'] === 'customers')
            @can('create', App\Models\Sale::class)
                @if ($partner->is_active)
                    <a href="{{ route('sales.quotes.create', ['customer' => $partner->id]) }}" class="btn btn-light">+ Devis</a>
                    <a href="{{ route('sales.orders.create', ['customer' => $partner->id]) }}" class="btn btn-primary">+ Commande</a>
                @endif
            @endcan
        @endif
        @can('update', $partner)
            <a href="{{ route($labels['route'].'.edit', $partner) }}" class="btn btn-light">Modifier</a>
        @endcan
    </x-page-header>

    @isset($stats)
        <section class="grid grid-4">
            <article class="card stat">
                <span class="stat-label">Commandes confirmées</span>
                <strong class="stat-value">{{ App\Support\Format::money($stats['orders_total']) }}</strong>
                <span class="stat-note">{{ $stats['orders'] }} commande(s)</span>
            </article>
            <article class="card stat">
                <span class="stat-label">Devis</span>
                <strong class="stat-value">{{ $stats['quotes'] }}</strong>
                <span class="stat-note">Tous statuts</span>
            </article>
            <article class="card stat">
                <span class="stat-label">Délai de paiement</span>
                <strong class="stat-value">{{ $partner->payment_terms ? $partner->payment_terms.' j' : 'Comptant' }}</strong>
                <span class="stat-note">Conditions</span>
            </article>
            <article class="card stat">
                <span class="stat-label">Plafond de crédit</span>
                <strong class="stat-value">{{ (float) $partner->credit_limit > 0 ? App\Support\Format::money($partner->credit_limit) : 'Aucun' }}</strong>
                <span class="stat-note">Suivi des paiements en phase 6</span>
            </article>
        </section>
    @endisset

    <div class="grid grid-2">
        <section class="card">
            <h3 class="card-title">Coordonnées</h3>
            <dl class="details">
                <dt>Type</dt><dd>{{ $partner->type->label() }}</dd>
                <dt>Contact</dt><dd>{{ $partner->contact_name ?: '—' }}</dd>
                <dt>Téléphone</dt><dd>@if ($partner->phone)<a href="tel:{{ $partner->phone }}">{{ $partner->phone }}</a>@else — @endif</dd>
                <dt>E-mail</dt><dd>@if ($partner->email)<a href="mailto:{{ $partner->email }}">{{ $partner->email }}</a>@else — @endif</dd>
                <dt>Adresse</dt><dd>{{ $partner->fullAddress() ?: '—' }}</dd>
                <dt>NINEA / NIF</dt><dd>{{ $partner->tax_id ?: '—' }}</dd>
            </dl>
        </section>
        <section class="card">
            <h3 class="card-title">Notes internes</h3>
            <p class="pre-line">{{ $partner->notes ?: 'Aucune note.' }}</p>
        </section>
    </div>

    @isset($sales)
        <section class="card">
            <div class="card-header">
                <h3 class="card-title">Devis et commandes</h3>
                <a href="{{ route('sales.orders.index', ['customer' => $partner->id]) }}" class="link-small">Toutes ses commandes →</a>
            </div>
            @include('sales._list', ['sales' => $sales, 'showCustomer' => false, 'showType' => true])
        </section>
    @endisset

    @can('delete', $partner)
        @if (! isset($sales) || $sales->isEmpty())
        <form method="POST" action="{{ route($labels['route'].'.destroy', $partner) }}" class="danger-zone" data-confirm="Archiver ce {{ $labels['singular'] }} ?">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger-light btn-sm">Archiver le {{ $labels['singular'] }}</button>
        </form>
        @endif
    @endcan
@endsection
