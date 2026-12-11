@extends('layouts.app')

@php
    $purchase = $kind->isPurchase();
    $prefix = $kind->routePrefix();
    $title = $purchase ? 'Factures fournisseurs' : 'Factures clients';
@endphp
@section('title', $title)

@section('content')
    <x-page-header :title="$title" :subtitle="$purchase ? 'Factures reçues de vos fournisseurs, à payer.' : 'Factures et avoirs émis, à encaisser.'">
        <a href="{{ route($prefix.'.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', [App\Models\Invoice::class, $kind])
            <a href="{{ route($prefix.'.create') }}" class="btn btn-primary">+ {{ $purchase ? 'Saisir une facture' : 'Nouvelle facture' }}</a>
        @endcan
    </x-page-header>

    <section class="grid grid-2">
        <article class="card stat">
            <span class="stat-label">{{ $purchase ? 'Reste à payer' : 'Reste à encaisser' }} (sélection)</span>
            <strong class="stat-value">{{ App\Support\Format::money($balance) }}</strong>
            <span class="stat-note">Factures émises non soldées</span>
        </article>
        <article class="card stat">
            <span class="stat-label">En retard</span>
            <strong class="stat-value">{{ $overdue }}</strong>
            <span class="stat-note"><a href="{{ route($prefix.'.index', ['status' => 'overdue']) }}">Voir les factures échues →</a></span>
        </article>
    </section>

    <section class="card">
        <x-search placeholder="Numéro, référence ou {{ $purchase ? 'fournisseur' : 'client' }}…">
            @unless ($purchase)
                <select name="kind" class="input input-auto" aria-label="Nature">
                    <option value="">Factures et avoirs</option>
                    <option value="customer_invoice" @selected(request('kind') === 'customer_invoice')>Factures</option>
                    <option value="customer_credit_note" @selected(request('kind') === 'customer_credit_note')>Avoirs</option>
                </select>
            @endunless
            <select name="status" class="input input-auto" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <option value="overdue" @selected(request('status') === 'overdue')>En retard</option>
                @foreach (App\Enums\InvoiceStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="input input-auto" aria-label="Du" title="Du">
            <input type="date" name="to" value="{{ request('to') }}" class="input input-auto" aria-label="Au" title="Au">
            @if (request('partner'))<input type="hidden" name="partner" value="{{ request('partner') }}">@endif
            <x-per-page />
        </x-search>

        @include('invoices._list', ['invoices' => $invoices, 'purchase' => $purchase])
        {{ $invoices->links() }}
    </section>
@endsection
