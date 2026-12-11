@extends('layouts.print')

@php
    $money = fn ($v) => App\Support\Format::money($v, $company->currency);
    $partner = $invoice->partner();
    $docTitle = match ($invoice->kind) {
        App\Enums\InvoiceKind::CreditNote => 'Facture d\'avoir',
        App\Enums\InvoiceKind::Supplier => 'Facture fournisseur (copie interne)',
        default => 'Facture',
    };
@endphp
@section('title', $docTitle.' '.$invoice->displayNumber())
@section('doc-title', $docTitle)
@section('doc-number', $invoice->displayNumber())
@section('doc-meta')
    <p>Date : {{ $invoice->issued_on->format('d/m/Y') }}</p>
    @if ($invoice->due_on && ! $invoice->isCreditNote())<p>Échéance : {{ $invoice->due_on->format('d/m/Y') }}</p>@endif
    @if ($invoice->creditedInvoice)<p>Sur facture : {{ $invoice->creditedInvoice->number }}</p>@endif
    @if ($invoice->sale)<p>Commande : {{ $invoice->sale->number }}</p>@endif
    @if ($invoice->reference)<p>Référence : {{ $invoice->reference }}</p>@endif
@endsection

@section('body')
    <section class="parties">
        <div class="party">
            <h2>{{ $invoice->kind->isPurchase() ? 'Fournisseur' : 'Facturé à' }}</h2>
            <strong>{{ $partner?->name }}</strong>
            @if ($partner?->contact_name)<span>À l'attention de {{ $partner->contact_name }}</span>@endif
            @if ($partner?->fullAddress())<span>{{ $partner->fullAddress() }}</span>@endif
            @if ($partner?->phone)<span>Tél. {{ $partner->phone }}</span>@endif
            @if ($partner?->tax_id)<span>NINEA / NIF : {{ $partner->tax_id }}</span>@endif
        </div>
        <div class="party">
            <h2>Conditions</h2>
            <span>Code : {{ $partner?->code }}</span>
            <span>Paiement : {{ $partner?->payment_terms ? $partner->payment_terms.' jours' : 'comptant' }}</span>
            <span>Établi par : {{ $invoice->user?->name ?? '—' }}</span>
            @if ($invoice->status === App\Enums\InvoiceStatus::Cancelled)<span class="stamp">Annulée</span>@endif
            @if ($invoice->isDraft())<span class="stamp">Brouillon — sans valeur</span>@endif
            @if ($invoice->status === App\Enums\InvoiceStatus::Paid && ! $invoice->isCreditNote())<span class="stamp">Payée</span>@endif
        </div>
    </section>

    <table>
        <thead><tr><th>Désignation</th><th class="num">Qté</th><th class="num">P.U. HT</th><th class="num">Remise</th><th class="num">TVA</th><th class="num">Total HT</th></tr></thead>
        <tbody>
            @foreach ($invoice->lines as $line)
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
        <p class="words">Arrêté{{ $invoice->isCreditNote() ? ' le présent avoir' : 'e la présente facture' }} à la somme de
            <strong>{{ App\Support\AmountInWords::money($invoice->total, $company->currency) }}</strong> toutes taxes comprises.</p>
        <dl class="totals">
            <dt>Total HT</dt><dd>{{ $money($invoice->subtotal) }}</dd>
            <dt>TVA</dt><dd>{{ $money($invoice->tax_total) }}</dd>
            <dt class="grand">Total TTC</dt><dd class="grand">{{ $money($invoice->total) }}</dd>
            @if ((float) $invoice->amount_paid > 0 && ! $invoice->isCreditNote())
                <dt>Déjà réglé</dt><dd>{{ $money($invoice->amount_paid) }}</dd>
                <dt class="grand">Reste à payer</dt><dd class="grand">{{ $money($invoice->balance()) }}</dd>
            @endif
        </dl>
    </div>

    @if ($invoice->notes)<p class="notes">{{ $invoice->notes }}</p>@endif

    <section class="signatures">
        <div>{{ $invoice->kind->isPurchase() ? 'Visa comptabilité' : 'Le client' }}</div>
        <div>Pour {{ $company->name }}</div>
    </section>
@endsection
