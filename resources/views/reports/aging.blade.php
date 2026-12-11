@extends('layouts.app')

@php($money = fn ($v) => (float) $v ? App\Support\Format::amount($v) : '')
@section('title', $side === 'suppliers' ? 'Balance âgée fournisseurs' : 'Balance âgée clients')

@section('content')
    <x-page-header :title="$side === 'suppliers' ? 'Balance âgée fournisseurs' : 'Balance âgée clients'" :subtitle="'Factures non soldées au '.now(App\Support\Format::timezone())->format('d/m/Y').', par retard après échéance · montants en '.$currentCompany->currency">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-light">⬇ Exporter</a>
    </x-page-header>

    @include('reports._tabs')

    <nav class="presets" aria-label="Côté">
        @can('sales.view')<a href="{{ route('reports.aging') }}" @class(['btn btn-sm', 'btn-primary' => $side === 'customers', 'btn-light' => $side !== 'customers'])>Clients (créances)</a>@endcan
        @can('purchases.view')<a href="{{ route('reports.aging', ['side' => 'suppliers']) }}" @class(['btn btn-sm', 'btn-primary' => $side === 'suppliers', 'btn-light' => $side !== 'suppliers'])>Fournisseurs (dettes)</a>@endcan
    </nav>

    <section class="grid grid-4">
        <article class="card stat"><span class="stat-label">Total dû</span><strong class="stat-value">{{ App\Support\Format::money($totals['total']) }}</strong></article>
        <article class="card stat"><span class="stat-label">Non échu</span><strong class="stat-value">{{ App\Support\Format::money($totals['not_due']) }}</strong></article>
        <article class="card stat"><span class="stat-label">En retard</span><strong class="stat-value amount-out">{{ App\Support\Format::money($totals['total'] - $totals['not_due']) }}</strong></article>
        <article class="card stat"><span class="stat-label">Plus de 90 jours</span><strong class="stat-value amount-out">{{ App\Support\Format::money($totals['over']) }}</strong></article>
    </section>

    <section class="card">
        <div class="table-wrapper">
            <table class="table table-stack table-compact">
                <thead><tr><th>{{ $side === 'suppliers' ? 'Fournisseur' : 'Client' }}</th><th class="text-right">Factures</th><th class="text-right">Non échu</th><th class="text-right">1-30 j</th><th class="text-right">31-60 j</th><th class="text-right">61-90 j</th><th class="text-right">+ 90 j</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td><a href="{{ route($side === 'suppliers' ? 'suppliers.show' : 'customers.show', $row['partner']) }}">{{ $row['partner']->name }}</a></td>
                            <td class="text-right">{{ $row['count'] }}</td>
                            @foreach (['not_due', 'd30', 'd60', 'd90', 'over'] as $key)
                                <td @class(['text-right nowrap', 'amount-out' => $key !== 'not_due' && $row[$key] > 0])>{{ $money($row[$key]) }}</td>
                            @endforeach
                            <td class="text-right nowrap"><strong>{{ $money($row['total']) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">Aucune facture en attente de paiement.</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot><tr><th colspan="2">Totaux</th>
                        @foreach (['not_due', 'd30', 'd60', 'd90', 'over', 'total'] as $key)<th class="text-right nowrap">{{ App\Support\Format::amount($totals[$key]) }}</th>@endforeach
                    </tr></tfoot>
                @endif
            </table>
        </div>
    </section>
@endsection
