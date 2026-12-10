@extends('layouts.print')

@php($isQuote = $sale->isQuote())
@php($money = fn ($v) => App\Support\Format::money($v, $company->currency))
@section('title', $sale->type->label().' '.$sale->number)
@section('doc-title', $isQuote ? 'Devis' : 'Bon de commande')
@section('doc-number', $sale->number)
@section('doc-meta')
    <p>Date : {{ $sale->issued_on->format('d/m/Y') }}</p>
    @if ($sale->due_on)<p>{{ $isQuote ? 'Valable jusqu\'au' : 'Livraison prévue le' }} : {{ $sale->due_on->format('d/m/Y') }}</p>@endif
    @if ($sale->customer_reference)<p>Votre référence : {{ $sale->customer_reference }}</p>@endif
@endsection

@section('body')
    <section class="parties">
        <div class="party">
            <h2>Client</h2>
            <strong>{{ $sale->customer->name }}</strong>
            @if ($sale->customer->contact_name)<span>À l'attention de {{ $sale->customer->contact_name }}</span>@endif
            @if ($sale->customer->fullAddress())<span>{{ $sale->customer->fullAddress() }}</span>@endif
            @if ($sale->customer->phone)<span>Tél. {{ $sale->customer->phone }}</span>@endif
            @if ($sale->customer->tax_id)<span>NINEA / NIF : {{ $sale->customer->tax_id }}</span>@endif
        </div>
        <div class="party">
            <h2>Conditions</h2>
            <span>Code client : {{ $sale->customer->code }}</span>
            <span>Paiement : {{ $sale->customer->payment_terms ? $sale->customer->payment_terms.' jours' : 'comptant' }}</span>
            <span>Établi par : {{ $sale->user?->name ?? '—' }}</span>
            @if ($sale->status === App\Enums\SaleStatus::Cancelled)<span class="stamp">Annulé</span>@endif
            @if ($sale->status === App\Enums\SaleStatus::Draft)<span class="stamp">Brouillon</span>@endif
        </div>
    </section>

    <table>
        <thead>
            <tr><th>Désignation</th><th class="num">Qté</th><th class="num">P.U. HT</th><th class="num">Remise</th><th class="num">TVA</th><th class="num">Total HT</th></tr>
        </thead>
        <tbody>
            @foreach ($sale->lines as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    <td class="num">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td>
                    <td class="num">{{ $money($line->unit_price) }}</td>
                    <td class="num">{{ (float) $line->discount_rate > 0 ? App\Support\Format::quantity($line->discount_rate).' %' : '' }}</td>
                    <td class="num">{{ App\Support\Format::quantity($line->tax_rate) }} %</td>
                    <td class="num">{{ $money($line->total_ht) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        <p class="words">Arrêté le présent {{ $isQuote ? 'devis' : 'bon de commande' }} à la somme de
            <strong>{{ App\Support\AmountInWords::money($sale->total, $company->currency) }}</strong> toutes taxes comprises.</p>
        <dl class="totals">
            <dt>Total HT</dt><dd>{{ $money($sale->subtotal) }}</dd>
            <dt>TVA</dt><dd>{{ $money($sale->tax_total) }}</dd>
            <dt class="grand">Total TTC</dt><dd class="grand">{{ $money($sale->total) }}</dd>
        </dl>
    </div>

    @if ($sale->notes)<p class="notes">{{ $sale->notes }}</p>@endif

    <section class="signatures">
        <div>{{ $isQuote ? 'Bon pour accord (date, signature et cachet du client)' : 'Le client' }}</div>
        <div>Pour {{ $company->name }}</div>
    </section>
@endsection
