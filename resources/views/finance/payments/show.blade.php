@extends('layouts.app')

@php
    $money = fn ($v) => App\Support\Format::money($v, $payment->currency);
    $foreign = $payment->currency !== $currentCompany->currency;
@endphp
@section('title', $payment->kind->label().' '.$payment->number)

@section('content')
    <x-page-header :title="$payment->kind->label().' '.$payment->number" :subtitle="$payment->paid_on->format('d/m/Y').' · '.$payment->account->name">
        @unless ($payment->kind->isTransfer())
            <a href="{{ route('finance.payments.print', $payment) }}" class="btn btn-light" target="_blank" rel="noopener">🖨 {{ $payment->kind->isIncoming() ? 'Reçu' : 'Bon de décaissement' }}</a>
        @endunless
    </x-page-header>

    @if ($payment->isCancelled())
        <div class="alert alert-danger">Opération annulée le {{ App\Support\Format::datetime($payment->cancelled_at) }} par {{ $payment->canceller?->name ?? '—' }}.</div>
    @endif

    <div class="grid grid-sidebar">
        <section class="card">
            <h3 class="card-title">Montant</h3>
            <p @class(['account-balance', 'amount-in' => $payment->kind->isIncoming(), 'amount-out' => ! $payment->kind->isIncoming()])>
                <strong>{{ $payment->kind->isIncoming() ? '+' : '−' }} {{ $money($payment->amount) }}</strong>
            </p>
            @if ($foreign)
                <p class="text-muted">Contre-valeur : {{ App\Support\Format::money($payment->amount_company) }} (taux {{ rtrim(rtrim(number_format((float) $payment->exchange_rate, 6, ',', ' '), '0'), ',') }})</p>
            @endif

            @if ($payment->allocations->isNotEmpty())
                <h3 class="card-title">Factures réglées</h3>
                <table class="table table-stack">
                    <thead><tr><th>Facture</th><th class="text-right">Montant imputé</th><th>État de la facture</th></tr></thead>
                    <tbody>
                        @foreach ($payment->allocations as $allocation)
                            <tr>
                                <td><a href="{{ route($allocation->invoice->kind->routePrefix().'.show', $allocation->invoice) }}">{{ $allocation->invoice->number }}</a></td>
                                <td class="text-right">{{ App\Support\Format::money($allocation->amount) }}</td>
                                <td><span class="pill {{ $allocation->invoice->status->pill() }}">{{ $allocation->invoice->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
        <section class="card">
            <h3 class="card-title">Détails</h3>
            <dl class="details">
                <dt>Compte</dt><dd><a href="{{ route('finance.accounts.show', $payment->account) }}">{{ $payment->account->name }}</a></dd>
                @if ($payment->customer)<dt>Client</dt><dd><a href="{{ route('customers.show', $payment->customer) }}">{{ $payment->customer->name }}</a></dd>@endif
                @if ($payment->supplier)<dt>Fournisseur</dt><dd><a href="{{ route('suppliers.show', $payment->supplier) }}">{{ $payment->supplier->name }}</a></dd>@endif
                @if ($payment->transferPayment)<dt>{{ $payment->kind === App\Enums\PaymentKind::TransferOut ? 'Vers' : 'Depuis' }}</dt>
                    <dd><a href="{{ route('finance.payments.show', $payment->transferPayment) }}">{{ $payment->transferPayment->account->name }}</a> ({{ App\Support\Format::money($payment->transferPayment->amount, $payment->transferPayment->currency) }})</dd>@endif
                @if ($payment->category)<dt>Catégorie</dt><dd>{{ $payment->category->name }}</dd>@endif
                @if ($payment->payee && ! $payment->kind->isTransfer())<dt>{{ $payment->kind->isIncoming() ? 'Payeur' : 'Bénéficiaire' }}</dt><dd>{{ $payment->payee }}</dd>@endif
                <dt>Mode</dt><dd>{{ $payment->method?->label() ?? '—' }}</dd>
                <dt>Référence</dt><dd>{{ $payment->reference ?: '—' }}</dd>
                <dt>Saisi par</dt><dd>{{ $payment->user?->name ?? '—' }}, le {{ App\Support\Format::datetime($payment->created_at) }}</dd>
                @if ($payment->notes)<dt>Remarques</dt><dd class="pre-line">{{ $payment->notes }}</dd>@endif
            </dl>
        </section>
    </div>

    @can('update', $payment)
        @unless ($payment->isCancelled())
            <form method="POST" action="{{ route('finance.payments.cancel', $payment) }}" class="danger-zone"
                  data-confirm="Annuler cette opération ?{{ $payment->allocations->isNotEmpty() ? ' Les factures réglées redeviendront à payer.' : '' }}{{ $payment->kind->isTransfer() ? ' Les deux côtés du virement seront annulés.' : '' }}">
                @csrf
                <button type="submit" class="btn btn-danger-light btn-sm">Annuler l'opération</button>
            </form>
        @endunless
    @endcan
@endsection
