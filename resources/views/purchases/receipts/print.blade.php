@extends('layouts.print')

@section('title', 'Bon de réception '.$receipt->number)
@section('doc-title', 'Bon de réception')
@section('doc-number', $receipt->number)
@section('doc-meta')
    <p>Date : {{ $receipt->received_on->format('d/m/Y') }}</p>
    <p>Commande : {{ $receipt->purchaseOrder->number }}</p>
    @if ($receipt->delivery_note)<p>BL fournisseur : {{ $receipt->delivery_note }}</p>@endif
@endsection

@section('body')
    <section class="parties">
        <div class="party">
            <h2>Fournisseur</h2>
            <strong>{{ $receipt->supplier->name }}</strong>
            @if ($receipt->supplier->fullAddress())<span>{{ $receipt->supplier->fullAddress() }}</span>@endif
            @if ($receipt->supplier->phone)<span>Tél. {{ $receipt->supplier->phone }}</span>@endif
        </div>
        <div class="party">
            <h2>Réception</h2>
            <span>Dépôt : {{ $receipt->warehouse->name }}</span>
            @if ($receipt->isCancelled())<span class="stamp">Annulé</span>@endif
        </div>
    </section>

    <table>
        <thead><tr><th>Désignation</th><th class="num">Quantité reçue</th><th class="num">Contrôle</th></tr></thead>
        <tbody>
            @foreach ($receipt->lines as $line)
                <tr><td>{{ $line->description }}</td><td class="num">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td><td></td></tr>
            @endforeach
        </tbody>
    </table>

    @if ($receipt->notes)<p class="notes">{{ $receipt->notes }}</p>@endif

    <section class="signatures">
        <div>Le livreur</div>
        <div>Réceptionné par (nom, date, signature)</div>
    </section>
@endsection
