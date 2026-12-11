@extends('layouts.app')

@section('title', 'Virement entre comptes')

@section('content')
    <x-page-header title="Virement entre comptes" subtitle="Ex. versement de la recette de la caisse à la banque." />

    <form method="POST" action="{{ route('finance.payments.transfer.store') }}" class="form card">
        @csrf
        @php($options = $accounts->mapWithKeys(fn ($a) => [$a->id => $a->type->icon().' '.$a->label()])->all())
        <div class="form-grid">
            <x-select name="from_account_id" label="Depuis le compte" :options="$options" required />
            <x-select name="to_account_id" label="Vers le compte" :options="$options" :value="$accounts->skip(1)->first()?->id" required />
            <x-input name="paid_on" label="Date" type="date" :value="$today" required />
            <x-input name="amount" label="Montant envoyé" inputmode="decimal" required />
            <x-input name="amount_received" label="Montant reçu" inputmode="decimal" hint="Uniquement entre deux devises différentes (vide : calculé avec les taux de change)." />
            <x-input name="reference" label="Référence" hint="N° de bordereau de versement…" />
        </div>
        <x-textarea name="notes" label="Remarques" />
        <div class="form-actions">
            <a href="{{ route('finance.payments.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer le virement</button>
        </div>
    </form>
@endsection
