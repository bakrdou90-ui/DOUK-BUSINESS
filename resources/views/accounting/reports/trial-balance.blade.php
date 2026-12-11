@extends('layouts.app')

@php($money = fn ($v) => (float) $v ? App\Support\Format::amount($v) : '')
@section('title', 'Balance générale')

@section('content')
    <x-page-header title="Balance générale" :subtitle="'Montants en '.$currentCompany->currency.' · du '.\Illuminate\Support\Carbon::parse($from)->format('d/m/Y').' au '.\Illuminate\Support\Carbon::parse($to)->format('d/m/Y')">
        <a href="{{ route('accounting.trial-balance.export', ['from' => $from, 'to' => $to]) }}" class="btn btn-light">⬇ Exporter</a>
    </x-page-header>

    @include('accounting._tabs')

    <section class="card">
        @include('accounting.reports._period')
        <div class="table-wrapper">
            <table class="table table-stack table-compact">
                <thead>
                    <tr><th>Compte</th><th>Intitulé</th><th class="text-right">Solde initial D</th><th class="text-right">Solde initial C</th><th class="text-right">Débit</th><th class="text-right">Crédit</th><th class="text-right">Solde D</th><th class="text-right">Solde C</th></tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td><a href="{{ route('accounting.ledger', ['account' => $row['id'], 'from' => $from, 'to' => $to]) }}"><code>{{ $row['code'] }}</code></a></td>
                            <td>{{ $row['name'] }}</td>
                            <td class="text-right nowrap">{{ $money($row['opening_debit']) }}</td>
                            <td class="text-right nowrap">{{ $money($row['opening_credit']) }}</td>
                            <td class="text-right nowrap">{{ $money($row['debit']) }}</td>
                            <td class="text-right nowrap">{{ $money($row['credit']) }}</td>
                            <td class="text-right nowrap"><strong>{{ $money($row['closing_debit']) }}</strong></td>
                            <td class="text-right nowrap"><strong>{{ $money($row['closing_credit']) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">Aucun mouvement sur la période.</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <th colspan="2">Totaux</th>
                            @foreach (['opening_debit', 'opening_credit', 'debit', 'credit', 'closing_debit', 'closing_credit'] as $key)
                                <th class="text-right nowrap">{{ App\Support\Format::amount($rows->sum($key)) }}</th>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <p class="field-hint">Une balance juste a des totaux débit et crédit égaux dans chaque paire de colonnes.</p>
    </section>
@endsection
