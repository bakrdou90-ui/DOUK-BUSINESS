@extends('layouts.print')

@section('title', 'Bon de livraison '.$delivery->number)
@section('doc-title', 'Bon de livraison')
@section('doc-number', $delivery->number)
@section('doc-meta')
    <p>Date : {{ $delivery->delivered_on->format('d/m/Y') }}</p>
    <p>Commande : {{ $delivery->sale->number }}</p>
    @if ($delivery->sale->customer_reference)<p>Votre référence : {{ $delivery->sale->customer_reference }}</p>@endif
@endsection

@section('body')
    <section class="parties">
        <div class="party">
            <h2>Livré à</h2>
            <strong>{{ $delivery->customer->name }}</strong>
            @if ($delivery->customer->contact_name)<span>À l'attention de {{ $delivery->customer->contact_name }}</span>@endif
            @if ($delivery->customer->fullAddress())<span>{{ $delivery->customer->fullAddress() }}</span>@endif
            @if ($delivery->customer->phone)<span>Tél. {{ $delivery->customer->phone }}</span>@endif
        </div>
        <div class="party">
            <h2>Expédition</h2>
            <span>Dépôt : {{ $delivery->warehouse->name }}</span>
            <span>Livreur : {{ $delivery->carrier ?: '—' }}</span>
            @if ($delivery->isCancelled())<span class="stamp">Annulé</span>@endif
        </div>
    </section>

    <table>
        <thead><tr><th>Désignation</th><th class="num">Quantité livrée</th><th class="num">Reçu (contrôle client)</th></tr></thead>
        <tbody>
            @foreach ($delivery->lines as $line)
                <tr><td>{{ $line->description }}</td><td class="num">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td><td></td></tr>
            @endforeach
        </tbody>
    </table>

    @if ($delivery->notes)<p class="notes">{{ $delivery->notes }}</p>@endif

    <section class="signatures">
        <div>Reçu en bon état par le client (nom, date, signature)</div>
        <div>Livreur</div>
    </section>
@endsection
