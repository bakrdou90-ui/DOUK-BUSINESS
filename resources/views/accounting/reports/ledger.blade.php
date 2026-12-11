@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::amount($v))
@section('title', 'Grand livre')

@section('content')
    <x-page-header title="Grand livre" :subtitle="($account ? $account->code.' — '.$account->name : 'Choisissez un compte').' · montants en '.$currentCompany->currency">
        @if ($account)
            <a href="{{ route('accounting.ledger.export', ['account' => $account->id, 'from' => $from, 'to' => $to]) }}" class="btn btn-light">⬇ Exporter</a>
        @endif
    </x-page-header>

    @include('accounting._tabs')

    <section class="card">
        @include('accounting.reports._period')
        <div class="table-wrapper">
            <table class="table table-stack table-compact">
                <thead><tr><th>Date</th><th>Journal</th><th>N° écriture</th><th>Libellé</th><th class="text-right">Débit</th><th class="text-right">Crédit</th><th class="text-right">Solde</th></tr></thead>
                <tbody>
                    <tr><td colspan="6"><em>Solde au {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }}</em></td><td class="text-right nowrap"><strong>{{ $money($opening) }}</strong></td></tr>
                    @forelse ($rows as $row)
                        @php($line = $row['line'])
                        <tr>
                            <td>{{ $line->entry->entry_date->format('d/m/Y') }}</td>
                            <td>{{ $line->entry->journal->code }}</td>
                            <td><a href="{{ route('accounting.entries.show', $line->journal_entry_id) }}">{{ $line->entry->number }}</a></td>
                            <td>{{ $line->label ?: $line->entry->label }}</td>
                            <td class="text-right nowrap">{{ (float) $line->debit ? $money($line->debit) : '' }}</td>
                            <td class="text-right nowrap">{{ (float) $line->credit ? $money($line->credit) : '' }}</td>
                            <td class="text-right nowrap">{{ $money($row['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Aucun mouvement sur la période.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Totaux de la période · solde final {{ $closing >= 0 ? 'débiteur' : 'créditeur' }}</th>
                        <th class="text-right nowrap">{{ $money($rows->sum(fn ($r) => (float) $r['line']->debit)) }}</th>
                        <th class="text-right nowrap">{{ $money($rows->sum(fn ($r) => (float) $r['line']->credit)) }}</th>
                        <th class="text-right nowrap">{{ $money($closing) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endsection
