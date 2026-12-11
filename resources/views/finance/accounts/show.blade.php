@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v, $account->currency))
@section('title', $account->name)

@section('content')
    <x-page-header :title="$account->type->icon().' '.$account->name" :subtitle="$account->type->label().' · '.$account->currency.($account->account_number ? ' · '.$account->account_number : '')">
        <a href="{{ route('finance.accounts.export', ['account' => $account, 'from' => $from, 'to' => $to]) }}" class="btn btn-light">⬇ Exporter le relevé</a>
        @can('update', $account)
            <a href="{{ route('finance.accounts.edit', $account) }}" class="btn btn-light">Modifier</a>
        @endcan
    </x-page-header>

    @include('finance._tabs')

    <section class="grid grid-4">
        <article class="card stat"><span class="stat-label">Solde au {{ \Illuminate\Support\Carbon::parse($from)->subDay()->format('d/m/Y') }}</span><strong class="stat-value">{{ $money($opening) }}</strong></article>
        <article class="card stat"><span class="stat-label">Entrées</span><strong class="stat-value amount-in">+ {{ $money($in) }}</strong></article>
        <article class="card stat"><span class="stat-label">Sorties</span><strong class="stat-value amount-out">− {{ $money($out) }}</strong></article>
        <article class="card stat"><span class="stat-label">Solde au {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }}</span><strong class="stat-value">{{ $money($closing) }}</strong></article>
    </section>

    <section class="card">
        <form method="GET" class="search-bar">
            <label>Du <input type="date" name="from" value="{{ $from }}" class="input input-auto"></label>
            <label>Au <input type="date" name="to" value="{{ $to }}" class="input input-auto"></label>
            <button class="btn btn-light">Afficher</button>
        </form>
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Date</th><th>Opération</th><th>Tiers / libellé</th><th class="text-right">Entrée</th><th class="text-right">Sortie</th><th class="text-right">Solde</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php($p = $row['payment'])
                        <tr @class(['cancelled' => $p->isCancelled()])>
                            <td>{{ $p->paid_on->format('d/m/Y') }}</td>
                            <td><a href="{{ route('finance.payments.show', $p) }}">{{ $p->number }}</a><br><small class="text-muted">{{ $p->kind->label() }}</small></td>
                            <td>{{ $p->counterparty() }}@if ($p->category)<br><small class="text-muted">{{ $p->category->name }}</small>@endif</td>
                            <td class="text-right amount-in">{{ $p->kind->isIncoming() ? $money($p->amount) : '' }}</td>
                            <td class="text-right amount-out">{{ $p->kind->isIncoming() ? '' : $money($p->amount) }}</td>
                            <td class="text-right nowrap">{{ $p->isCancelled() ? 'annulée' : $money($row['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune opération sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
