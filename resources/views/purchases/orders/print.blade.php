@extends('layouts.print')

@php($money = fn ($v) => App\Support\Format::money($v, $company->currency))
@section('title', 'Bon de commande '.$order->number)
@section('doc-title', 'Bon de commande')
@section('doc-number', $order->number)
@section('doc-meta')
    <p>Date : {{ $order->ordered_on->format('d/m/Y') }}</p>
    @if ($order->expected_on)<p>Livraison souhaitée le : {{ $order->expected_on->format('d/m/Y') }}</p>@endif
    @if ($order->supplier_reference)<p>Votre référence : {{ $order->supplier_reference }}</p>@endif
@endsection

@section('body')
    <section class="parties">
        <div class="party">
            <h2>Fournisseur</h2>
            <strong>{{ $order->supplier->name }}</strong>
            @if ($order->supplier->contact_name)<span>À l'attention de {{ $order->supplier->contact_name }}</span>@endif
            @if ($order->supplier->fullAddress())<span>{{ $order->supplier->fullAddress() }}</span>@endif
            @if ($order->supplier->phone)<span>Tél. {{ $order->supplier->phone }}</span>@endif
        </div>
        <div class="party">
            <h2>Livraison</h2>
            <span>{{ $order->warehouse?->name ?? ($company->address ?: $company->name) }}</span>
            <span>Établi par : {{ $order->user?->name ?? '—' }}</span>
            @if ($order->status === App\Enums\PurchaseStatus::Cancelled)<span class="stamp">Annulé</span>@endif
            @if ($order->status === App\Enums\PurchaseStatus::Draft)<span class="stamp">Brouillon</span>@endif
        </div>
    </section>

    <table>
        <thead><tr><th>Désignation</th><th class="num">Qté</th><th class="num">P.U. HT</th><th class="num">Remise</th><th class="num">TVA</th><th class="num">Total HT</th></tr></thead>
        <tbody>
            @foreach ($order->lines as $line)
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
        <p class="words">Arrêté le présent bon de commande à la somme de <strong>{{ App\Support\AmountInWords::money($order->total, $company->currency) }}</strong> toutes taxes comprises.</p>
        <dl class="totals">
            <dt>Total HT</dt><dd>{{ $money($order->subtotal) }}</dd>
            <dt>TVA</dt><dd>{{ $money($order->tax_total) }}</dd>
            <dt class="grand">Total TTC</dt><dd class="grand">{{ $money($order->total) }}</dd>
        </dl>
    </div>

    @if ($order->notes)<p class="notes">{{ $order->notes }}</p>@endif

    <section class="signatures">
        <div>Le fournisseur (accord)</div>
        <div>Pour {{ $company->name }}</div>
    </section>
@endsection
