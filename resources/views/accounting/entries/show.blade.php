@extends('layouts.app')

@section('title', 'Écriture '.$entry->number)

@section('content')
    <x-page-header :title="'Écriture '.$entry->number" :subtitle="$entry->journal->code.' — '.$entry->journal->name.' · '.$entry->entry_date->format('d/m/Y')" />

    @if ($entry->reversal)
        <div class="alert alert-warning">Écriture contre-passée par <a href="{{ route('accounting.entries.show', $entry->reversal) }}">{{ $entry->reversal->number }}</a>.</div>
    @endif
    @if ($entry->reversedEntry)
        <div class="alert alert-info">Contre-passation de l'écriture <a href="{{ route('accounting.entries.show', $entry->reversedEntry) }}">{{ $entry->reversedEntry->number }}</a>.</div>
    @endif

    <div class="grid grid-sidebar">
        <section class="card">
            <h3 class="card-title">{{ $entry->label }}</h3>
            <div class="table-wrapper">
                <table class="table table-stack">
                    <thead><tr><th>Compte</th><th>Libellé</th><th>Tiers</th><th class="text-right">Débit</th><th class="text-right">Crédit</th></tr></thead>
                    <tbody>
                        @foreach ($entry->lines as $line)
                            <tr>
                                <td><a href="{{ route('accounting.ledger', ['account' => $line->ledger_account_id, 'from' => $entry->entry_date->copy()->startOfYear()->toDateString(), 'to' => $entry->entry_date->toDateString()]) }}"><code>{{ $line->account->code }}</code></a> {{ $line->account->name }}</td>
                                <td>{{ $line->label ?: '—' }}</td>
                                <td>{{ $line->customer?->name ?? $line->supplier?->name ?? '' }}</td>
                                <td class="text-right nowrap">{{ (float) $line->debit ? App\Support\Format::money($line->debit) : '' }}</td>
                                <td class="text-right nowrap">{{ (float) $line->credit ? App\Support\Format::money($line->credit) : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3">Total</th><th class="text-right nowrap">{{ App\Support\Format::money($entry->lines->sum('debit')) }}</th><th class="text-right nowrap">{{ App\Support\Format::money($entry->lines->sum('credit')) }}</th></tr>
                    </tfoot>
                </table>
            </div>
        </section>
        <section class="card">
            <h3 class="card-title">Détails</h3>
            <dl class="details">
                <dt>Journal</dt><dd>{{ $entry->journal->code }} — {{ $entry->journal->name }}</dd>
                <dt>Date</dt><dd>{{ $entry->entry_date->format('d/m/Y') }}</dd>
                <dt>Référence</dt><dd>{{ $entry->reference ?: '—' }}</dd>
                <dt>Origine</dt>
                <dd>
                    @switch(true)
                        @case($entry->source instanceof App\Models\Invoice)
                            <a href="{{ route($entry->source->kind->routePrefix().'.show', $entry->source) }}">{{ $entry->source->kind->label() }} {{ $entry->source->number }}</a>
                            @break
                        @case($entry->source instanceof App\Models\Payment)
                            <a href="{{ route('finance.payments.show', $entry->source) }}">Opération {{ $entry->source->number }}</a>
                            @break
                        @case($entry->source instanceof App\Models\Payslip)
                            <a href="{{ route('hr.payslips.show', $entry->source) }}">Bulletin {{ $entry->source->number }}</a>
                            @break
                        @default
                            Saisie manuelle
                    @endswitch
                </dd>
                <dt>Saisie par</dt><dd>{{ $entry->user?->name ?? 'Automatique' }}, le {{ App\Support\Format::datetime($entry->created_at) }}</dd>
            </dl>
            <p class="field-hint">Une écriture validée ne se modifie pas : on la corrige par une contre-passation.</p>
        </section>
    </div>

    @can('create', App\Models\JournalEntry::class)
        @if (! $entry->source_type && ! $entry->reversal && ! $entry->reversed_entry_id)
            <form method="POST" action="{{ route('accounting.entries.reverse', $entry) }}" class="danger-zone" data-confirm="Contre-passer cette écriture ? Une écriture inverse sera créée à la date du jour.">
                @csrf
                <button type="submit" class="btn btn-danger-light btn-sm">Contre-passer</button>
            </form>
        @endif
    @endcan
@endsection
