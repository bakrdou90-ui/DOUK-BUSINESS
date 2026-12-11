@extends('layouts.app')

@section('title', 'Journaux comptables')

@section('content')
    <x-page-header title="Comptabilité" subtitle="Écritures générées automatiquement par les factures, règlements et bulletins de paie (plan SYSCOHADA).">
        <a href="{{ route('accounting.entries.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', App\Models\JournalEntry::class)
            <a href="{{ route('accounting.entries.create') }}" class="btn btn-primary">+ Écriture manuelle</a>
        @endcan
    </x-page-header>

    @include('accounting._tabs')

    <section class="card">
        <x-search placeholder="N° d'écriture, libellé ou référence…">
            <select name="journal" class="input input-auto" aria-label="Journal">
                <option value="">Tous les journaux</option>
                @foreach ($journals as $journal)
                    <option value="{{ $journal->code }}" @selected(request('journal') === $journal->code)>{{ $journal->code }} — {{ $journal->name }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="input input-auto" aria-label="Du" title="Du">
            <input type="date" name="to" value="{{ request('to') }}" class="input input-auto" aria-label="Au" title="Au">
            <x-per-page />
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Date</th><th>N°</th><th>Journal</th><th>Libellé</th><th>Comptes</th><th class="text-right">Montant</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
                            <td><a href="{{ route('accounting.entries.show', $entry) }}"><strong>{{ $entry->number }}</strong></a></td>
                            <td><span class="pill pill-muted">{{ $entry->journal->code }}</span></td>
                            <td>{{ $entry->label }}@if ($entry->reference)<br><small class="text-muted">Réf. {{ $entry->reference }}</small>@endif</td>
                            <td><small>{{ $entry->lines->map(fn ($l) => $l->account->code)->unique()->implode(' · ') }}</small></td>
                            <td class="text-right nowrap">{{ App\Support\Format::money($entry->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune écriture. Les écritures apparaissent dès qu'une facture est émise ou qu'un règlement est saisi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->links() }}
    </section>
@endsection
