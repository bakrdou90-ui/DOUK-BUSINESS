@extends('layouts.app')

@section('title', 'Nouvelle écriture')

@section('content')
    <x-page-header title="Écriture manuelle" subtitle="Opérations diverses : à-nouveaux, amortissements, régularisations… Le total des débits doit égaler celui des crédits." />

    @include('accounting._tabs')

    <form method="POST" action="{{ route('accounting.entries.store') }}" class="form card" data-entry-form>
        @csrf
        <div class="form-grid grid-3">
            <x-select name="journal" label="Journal" :options="$journals" value="OD" required />
            <x-input name="entry_date" label="Date" type="date" :value="$today" required />
            <x-input name="reference" label="Référence (pièce)" />
        </div>
        <x-input name="label" label="Libellé" required maxlength="255" hint="Ex. Capital initial, dotation aux amortissements de mars…" />

        <div class="table-wrapper">
            <table class="table">
                <thead><tr><th>Compte</th><th>Libellé de ligne</th><th class="text-right">Débit</th><th class="text-right">Crédit</th><th></th></tr></thead>
                <tbody data-entry-lines>
                    @foreach (old('lines', array_fill(0, 2, [])) as $index => $line)
                        @include('accounting.entries._line', ['index' => $index, 'line' => $line])
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2"><button type="button" class="btn btn-light btn-sm" data-add-entry-line>+ Ajouter une ligne</button></th>
                        <th class="text-right" data-entry-total="debit">0</th>
                        <th class="text-right" data-entry-total="credit">0</th>
                        <th></th>
                    </tr>
                    <tr><td colspan="5" class="text-right"><span data-entry-gap class="text-muted"></span></td></tr>
                </tfoot>
            </table>
        </div>
        <template data-entry-template>@include('accounting.entries._line', ['index' => '__INDEX__', 'line' => []])</template>
        @error('lines')<p class="field-error">{{ $message }}</p>@enderror
        @foreach ($errors->get('lines.*') as $messages)
            <p class="field-error">{{ $messages[0] }}</p>
        @endforeach

        <div class="form-actions">
            <a href="{{ route('accounting.entries.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer l'écriture</button>
        </div>
    </form>
@endsection
