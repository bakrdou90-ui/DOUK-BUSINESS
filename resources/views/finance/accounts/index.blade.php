@extends('layouts.app')

@section('title', 'Trésorerie')

@section('content')
    <x-page-header title="Trésorerie" :subtitle="'Disponible (comptes en '.$currentCompany->currency.') : '.App\Support\Format::money($total)">
        @can('create', App\Models\Payment::class)
            <a href="{{ route('finance.payments.transfer') }}" class="btn btn-light">⇄ Virement</a>
            <a href="{{ route('finance.payments.create', ['kind' => 'expense']) }}" class="btn btn-light">− Dépense</a>
            <a href="{{ route('finance.payments.create', ['kind' => 'customer_payment']) }}" class="btn btn-primary">+ Encaisser</a>
        @endcan
    </x-page-header>

    @include('finance._tabs')

    <section class="grid grid-3">
        @foreach ($accounts as $account)
            <article @class(['card', 'account-card', 'inactive' => ! $account->is_active])>
                <span class="stat-label">{{ $account->type->icon() }} {{ $account->type->label() }}@if ($account->is_default) · par défaut @endif @unless ($account->is_active) · désactivé @endunless</span>
                <a href="{{ route('finance.accounts.show', $account) }}"><strong>{{ $account->name }}</strong></a>
                <span @class(['account-balance', 'amount-out' => $balances[$account->id] < 0])>{{ App\Support\Format::money($balances[$account->id], $account->currency) }}</span>
                <span class="text-muted">{{ collect([$account->bank_name, $account->account_number])->filter()->implode(' · ') ?: ' ' }}</span>
            </article>
        @endforeach
        @can('create', App\Models\TreasuryAccount::class)
            <article class="card account-card">
                <span class="stat-label">Nouveau compte</span>
                <p class="text-muted">Banque, Wave, Orange Money, caisse de boutique…</p>
                <a href="{{ route('finance.accounts.create') }}" class="btn btn-light">+ Ajouter un compte</a>
            </article>
        @endcan
    </section>
@endsection
