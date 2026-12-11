@extends('layouts.app')

@php($customers = $side === 'customers')
@section('title', $customers ? 'Créances clients' : 'Dettes fournisseurs')

@section('content')
    <x-page-header :title="$customers ? 'Créances clients' : 'Dettes fournisseurs'" :subtitle="'Total restant dû : '.App\Support\Format::money($rows->sum('balance')).' · dont échu : '.App\Support\Format::money($rows->sum('overdue'))">
        <a href="{{ route('finance.balances.export', ['side' => $side]) }}" class="btn btn-light">⬇ Exporter</a>
    </x-page-header>

    @include('finance._tabs')

    <div class="kind-switch">
        <a href="{{ route('finance.balances.index') }}" @class(['btn', 'btn-sm', 'btn-primary' => $customers, 'btn-light' => ! $customers])>Clients (à encaisser)</a>
        <a href="{{ route('finance.balances.index', ['side' => 'suppliers']) }}" @class(['btn', 'btn-sm', 'btn-primary' => ! $customers, 'btn-light' => $customers])>Fournisseurs (à payer)</a>
    </div>

    <section class="card">
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>{{ $customers ? 'Client' : 'Fournisseur' }}</th><th>Téléphone</th><th class="text-right">Factures</th><th class="text-right">Reste dû</th><th class="text-right">Dont échu</th><th>Plus ancienne échéance</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td><a href="{{ route($customers ? 'customers.show' : 'suppliers.show', $row['partner']) }}"><strong>{{ $row['partner']->name }}</strong></a></td>
                            <td>{{ $row['partner']->phone ?: '—' }}</td>
                            <td class="text-right">{{ $row['count'] }}</td>
                            <td class="text-right nowrap">{{ App\Support\Format::money($row['balance']) }}</td>
                            <td @class(['text-right', 'nowrap', 'amount-out' => $row['overdue'] > 0])>{{ $row['overdue'] > 0 ? App\Support\Format::money($row['overdue']) : '—' }}</td>
                            <td>{{ $row['oldest']?->format('d/m/Y') ?? '—' }}</td>
                            <td class="actions">
                                @can('create', App\Models\Payment::class)
                                    <a href="{{ route('finance.payments.create', ['kind' => $customers ? 'customer_payment' : 'supplier_payment', 'partner' => $row['partner']->id]) }}" class="btn btn-light btn-sm">{{ $customers ? 'Encaisser' : 'Payer' }}</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Rien à {{ $customers ? 'encaisser' : 'payer' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
