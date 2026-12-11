@extends('layouts.print')

@php
    $money = fn ($v) => App\Support\Format::money($v, $payment->currency);
    $in = $payment->kind->isIncoming();
@endphp
@section('title', ($in ? 'Reçu ' : 'Bon de décaissement ').$payment->number)
@section('doc-title', $in ? 'Reçu de paiement' : 'Bon de décaissement')
@section('doc-number', $payment->number)
@section('doc-meta')
    <p>Date : {{ $payment->paid_on->format('d/m/Y') }}</p>
    <p>Compte : {{ $payment->account->name }}</p>
    @if ($payment->reference)<p>Référence : {{ $payment->reference }}</p>@endif
@endsection

@section('body')
    <section class="parties">
        <div class="party">
            <h2>{{ $in ? 'Reçu de' : 'Payé à' }}</h2>
            <strong>{{ $payment->counterparty() }}</strong>
            @if ($payment->category)<span>{{ $payment->category->name }}</span>@endif
        </div>
        <div class="party">
            <h2>Paiement</h2>
            <span>Mode : {{ $payment->method?->label() ?? '—' }}</span>
            <span>Saisi par : {{ $payment->user?->name ?? '—' }}</span>
            @if ($payment->isCancelled())<span class="stamp">Annulé</span>@endif
        </div>
    </section>

    @if ($payment->allocations->isNotEmpty())
        <table>
            <thead><tr><th>Facture réglée</th><th class="num">Montant</th></tr></thead>
            <tbody>
                @foreach ($payment->allocations as $allocation)
                    <tr><td>{{ $allocation->invoice->number }}</td><td class="num">{{ App\Support\Format::money($allocation->amount, $company->currency) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="summary">
        <p class="words">{{ $in ? 'Reçu la somme de' : 'Payé la somme de' }} <strong>{{ App\Support\AmountInWords::money($payment->amount, $payment->currency) }}</strong>.</p>
        <dl class="totals"><dt class="grand">Montant</dt><dd class="grand">{{ $money($payment->amount) }}</dd></dl>
    </div>

    @if ($payment->notes)<p class="notes">{{ $payment->notes }}</p>@endif

    <section class="signatures">
        <div>{{ $in ? 'Le payeur' : 'Le bénéficiaire (signature)' }}</div>
        <div>Pour {{ $company->name }}</div>
    </section>
@endsection
