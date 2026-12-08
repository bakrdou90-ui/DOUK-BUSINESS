@extends('layouts.app')

@section('title', 'Mouvements de stock')

@section('content')
    <x-page-header title="Mouvements de stock" subtitle="Historique complet des entrées, sorties, inventaires et transferts.">
        <a href="{{ route('stock.movements.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('stock.manage')
            <a href="{{ route('stock.movements.create') }}" class="btn btn-primary">+ Mouvement</a>
            <a href="{{ route('stock.transfer.create') }}" class="btn btn-light">Transfert</a>
        @endcan
    </x-page-header>

    <section class="card">
        <form method="GET" class="search-bar">
            @if (request('product'))<input type="hidden" name="product" value="{{ request('product') }}">@endif
            <select name="warehouse" class="input input-auto" aria-label="Dépôt">
                <option value="">Tous les dépôts</option>
                @foreach ($warehouses as $id => $name)<option value="{{ $id }}" @selected(request('warehouse') == $id)>{{ $name }}</option>@endforeach
            </select>
            <select name="type" class="input input-auto" aria-label="Type">
                <option value="">Tous les types</option>
                @foreach (App\Enums\StockMovementType::cases() as $type)<option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>@endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="input input-auto" aria-label="Du">
            <input type="date" name="to" value="{{ request('to') }}" class="input input-auto" aria-label="Au">
            <x-per-page />
            <button type="submit" class="btn btn-light">Filtrer</button>
            @if (request()->query())<a href="{{ route('stock.movements.index') }}" class="btn btn-link">Réinitialiser</a>@endif
        </form>

        @include('inventory.movements._table', ['movements' => $movements])
        {{ $movements->links() }}
    </section>
@endsection
