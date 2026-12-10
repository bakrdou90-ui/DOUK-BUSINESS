@extends('layouts.app')

@section('title', 'Livraisons')

@section('content')
    <x-page-header title="Bons de livraison" subtitle="Chaque bon validé a fait sortir le stock du dépôt indiqué." />

    <section class="card">
        <x-search placeholder="Numéro de bon, de commande ou client…">
            <select name="status" class="input input-auto" aria-label="État">
                <option value="">Tous</option>
                <option value="validated" @selected(request('status') === 'validated')>Validés</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Annulés</option>
            </select>
            <x-per-page />
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Bon</th><th>Date</th><th>Client</th><th>Commande</th><th>Dépôt</th><th>État</th></tr></thead>
                <tbody>
                    @forelse ($deliveries as $delivery)
                        <tr>
                            <td><a href="{{ route('sales.deliveries.show', $delivery) }}"><strong>{{ $delivery->number }}</strong></a></td>
                            <td>{{ $delivery->delivered_on->format('d/m/Y') }}</td>
                            <td>{{ $delivery->customer->name }}</td>
                            <td><a href="{{ route('sales.orders.show', $delivery->sale) }}">{{ $delivery->sale->number }}</a></td>
                            <td>{{ $delivery->warehouse->name }}</td>
                            <td>@if ($delivery->isCancelled())<span class="pill pill-danger">Annulé</span>@else<span class="pill pill-success">Validé</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune livraison. Les livraisons se font depuis une commande confirmée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $deliveries->links() }}
    </section>
@endsection
