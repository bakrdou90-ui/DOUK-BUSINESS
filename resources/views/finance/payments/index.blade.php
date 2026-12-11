@extends('layouts.app')

@section('title', 'Opérations de trésorerie')

@section('content')
    <x-page-header title="Opérations" subtitle="Encaissements, paiements, dépenses et virements.">
        <a href="{{ route('finance.payments.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', App\Models\Payment::class)
            <a href="{{ route('finance.payments.transfer') }}" class="btn btn-light">⇄ Virement</a>
            <a href="{{ route('finance.payments.create', ['kind' => 'expense']) }}" class="btn btn-light">− Dépense</a>
            <a href="{{ route('finance.payments.create', ['kind' => 'supplier_payment']) }}" class="btn btn-light">Payer un fournisseur</a>
            <a href="{{ route('finance.payments.create', ['kind' => 'customer_payment']) }}" class="btn btn-primary">+ Encaisser</a>
        @endcan
    </x-page-header>

    @include('finance._tabs')

    <section class="grid grid-2">
        <article class="card stat"><span class="stat-label">Entrées de la sélection (hors virements)</span><strong class="stat-value amount-in">{{ App\Support\Format::money($totalIn) }}</strong></article>
        <article class="card stat"><span class="stat-label">Sorties de la sélection (hors virements)</span><strong class="stat-value amount-out">{{ App\Support\Format::money($totalOut) }}</strong></article>
    </section>

    <section class="card">
        <x-search placeholder="Numéro, tiers ou référence…">
            <select name="kind" class="input input-auto" aria-label="Nature">
                <option value="">Toutes natures</option>
                @foreach (App\Enums\PaymentKind::cases() as $kind)
                    <option value="{{ $kind->value }}" @selected(request('kind') === $kind->value)>{{ $kind->label() }}</option>
                @endforeach
            </select>
            <select name="account" class="input input-auto" aria-label="Compte">
                <option value="">Tous les comptes</option>
                @foreach ($accounts as $id => $name)
                    <option value="{{ $id }}" @selected((string) request('account') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="category" class="input input-auto" aria-label="Catégorie">
                <option value="">Toutes catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->direction === 'in' ? '+' : '−' }} {{ $category->name }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="input input-auto" aria-label="Du" title="Du">
            <input type="date" name="to" value="{{ request('to') }}" class="input input-auto" aria-label="Au" title="Au">
            <x-per-page />
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Date</th><th>Numéro</th><th>Nature</th><th>Compte</th><th>Tiers / catégorie</th><th class="text-right">Montant</th></tr></thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr @class(['cancelled' => $payment->isCancelled()])>
                            <td>{{ $payment->paid_on->format('d/m/Y') }}</td>
                            <td><a href="{{ route('finance.payments.show', $payment) }}"><strong>{{ $payment->number }}</strong></a></td>
                            <td>{{ $payment->kind->label() }}</td>
                            <td>{{ $payment->account->name }}</td>
                            <td>{{ $payment->counterparty() }}@if ($payment->category)<br><small class="text-muted">{{ $payment->category->name }}</small>@endif</td>
                            <td @class(['text-right', 'amount-in' => $payment->kind->isIncoming(), 'amount-out' => ! $payment->kind->isIncoming()])>
                                {{ $payment->kind->isIncoming() ? '+' : '−' }} {{ App\Support\Format::money($payment->amount, $payment->currency) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune opération.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    </section>
@endsection
