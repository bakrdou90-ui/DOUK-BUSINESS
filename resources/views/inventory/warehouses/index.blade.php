@extends('layouts.app')

@section('title', 'Dépôts')

@section('content')
    <x-page-header title="Dépôts et magasins" subtitle="Les lieux de stockage de {{ $currentCompany->name }}.">
        @can('warehouses.manage')
            <a href="{{ route('warehouses.create') }}" class="btn btn-primary">+ Nouveau dépôt</a>
        @endcan
    </x-page-header>

    <section class="card">
        <table class="table table-stack">
            <thead><tr><th>Code</th><th>Nom</th><th>Adresse</th><th class="text-right">Produits en stock</th><th>État</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @foreach ($warehouses as $warehouse)
                    <tr>
                        <td><code>{{ $warehouse->code }}</code></td>
                        <td><strong>{{ $warehouse->name }}</strong> @if ($warehouse->is_default)<span class="pill pill-info">Par défaut</span>@endif</td>
                        <td>{{ $warehouse->address ?: '—' }}</td>
                        <td class="text-right"><a href="{{ route('stock.movements.index', ['warehouse' => $warehouse->id]) }}">{{ $warehouse->products_in_stock }}</a></td>
                        <td>@if ($warehouse->is_active)<span class="pill pill-success">Actif</span>@else<span class="pill pill-muted">Désactivé</span>@endif</td>
                        <td class="text-right">
                            @can('warehouses.manage')<a href="{{ route('warehouses.edit', $warehouse) }}" class="btn btn-light btn-sm">Modifier</a>@endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
