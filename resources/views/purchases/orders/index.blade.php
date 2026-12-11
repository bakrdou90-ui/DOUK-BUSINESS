@extends('layouts.app')

@section('title', 'Commandes fournisseurs')

@section('content')
    <x-page-header title="Commandes fournisseurs" subtitle="Bons de commande envoyés à vos fournisseurs, à réceptionner en stock.">
        <a href="{{ route('purchases.orders.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', App\Models\PurchaseOrder::class)
            <a href="{{ route('purchases.orders.create') }}" class="btn btn-primary">+ Nouvelle commande</a>
        @endcan
    </x-page-header>

    <section class="card">
        <x-search placeholder="Numéro, fournisseur ou référence…">
            <select name="status" class="input input-auto" aria-label="Statut">
                <option value="">Tous les statuts</option>
                @foreach (App\Enums\PurchaseStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="input input-auto" aria-label="Du" title="Du">
            <input type="date" name="to" value="{{ request('to') }}" class="input input-auto" aria-label="Au" title="Au">
            @if (request('supplier'))<input type="hidden" name="supplier" value="{{ request('supplier') }}">@endif
            <x-per-page />
        </x-search>

        @include('purchases.orders._list', ['orders' => $orders])

        <p class="list-total">Total de la sélection (hors annulées) : <strong>{{ App\Support\Format::money($sum) }}</strong></p>
        {{ $orders->links() }}
    </section>
@endsection
