@extends('layouts.app')

@section('title', 'Bon de livraison '.$delivery->number)

@section('content')
    <x-page-header :title="'Bon de livraison '.$delivery->number" :subtitle="$delivery->customer->name.' · '.$delivery->delivered_on->format('d/m/Y')">
        <a href="{{ route('sales.deliveries.print', $delivery) }}" class="btn btn-light" target="_blank" rel="noopener">🖨 Imprimer</a>
        <a href="{{ route('sales.orders.show', $delivery->sale) }}" class="btn btn-light">Commande {{ $delivery->sale->number }}</a>
    </x-page-header>

    @if ($delivery->isCancelled())
        <div class="alert alert-danger">Bon annulé le {{ App\Support\Format::datetime($delivery->cancelled_at) }} par {{ $delivery->canceller?->name ?? '—' }} : le stock a été remis dans « {{ $delivery->warehouse->name }} ».</div>
    @endif

    <div class="grid grid-sidebar">
        <section class="card">
            <h3 class="card-title">Articles livrés</h3>
            <table class="table table-stack">
                <thead><tr><th>Désignation</th><th class="text-right">Quantité</th></tr></thead>
                <tbody>
                    @foreach ($delivery->lines as $line)
                        <tr><td>{{ $line->description }}</td><td class="text-right">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
        <section class="card">
            <h3 class="card-title">Détails</h3>
            <dl class="details">
                <dt>Client</dt><dd><a href="{{ route('customers.show', $delivery->customer) }}">{{ $delivery->customer->name }}</a></dd>
                <dt>Dépôt</dt><dd>{{ $delivery->warehouse->name }}</dd>
                <dt>Livreur</dt><dd>{{ $delivery->carrier ?: '—' }}</dd>
                <dt>Saisi par</dt><dd>{{ $delivery->user?->name ?? '—' }}, le {{ App\Support\Format::datetime($delivery->created_at) }}</dd>
                @if ($delivery->notes)<dt>Remarques</dt><dd class="pre-line">{{ $delivery->notes }}</dd>@endif
            </dl>
        </section>
    </div>

    @can('update', $delivery)
        @unless ($delivery->isCancelled())
            <form method="POST" action="{{ route('sales.deliveries.cancel', $delivery) }}" class="danger-zone" data-confirm="Annuler ce bon de livraison ? Les quantités seront remises en stock et la commande redeviendra à livrer.">
                @csrf
                <button type="submit" class="btn btn-danger-light btn-sm">Annuler le bon (remise en stock)</button>
            </form>
        @endunless
    @endcan
@endsection
