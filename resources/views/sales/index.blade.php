@extends('layouts.app')

@php($isQuote = $type === App\Enums\SaleType::Quote)
@section('title', $isQuote ? 'Devis' : 'Commandes clients')

@section('content')
    <x-page-header :title="$isQuote ? 'Devis' : 'Commandes clients'"
                   :subtitle="$isQuote ? 'Propositions de prix envoyées à vos clients.' : 'Commandes confirmées par vos clients, à livrer.'">
        <a href="{{ route('sales.'.$type->slug().'.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', App\Models\Sale::class)
            <a href="{{ route('sales.'.$type->slug().'.create') }}" class="btn btn-primary">+ {{ $isQuote ? 'Nouveau devis' : 'Nouvelle commande' }}</a>
        @endcan
    </x-page-header>

    <section class="card">
        <x-search placeholder="Numéro, client ou référence…">
            <select name="status" class="input input-auto" aria-label="Statut">
                <option value="">Tous les statuts</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="input input-auto" aria-label="Du" title="Du">
            <input type="date" name="to" value="{{ request('to') }}" class="input input-auto" aria-label="Au" title="Au">
            @if (request('customer'))<input type="hidden" name="customer" value="{{ request('customer') }}">@endif
            <x-per-page />
        </x-search>

        @include('sales._list', ['sales' => $sales, 'showCustomer' => true])

        <p class="list-total">Total de la sélection (hors annulés) : <strong>{{ App\Support\Format::money($sum) }}</strong></p>
        {{ $sales->links() }}
    </section>
@endsection
