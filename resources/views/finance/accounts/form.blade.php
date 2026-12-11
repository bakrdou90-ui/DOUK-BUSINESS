@extends('layouts.app')

@section('title', $account->exists ? 'Modifier '.$account->name : 'Nouveau compte')

@section('content')
    <x-page-header :title="$account->exists ? 'Modifier '.$account->name : 'Nouveau compte de trésorerie'" />

    <form method="POST" action="{{ $account->exists ? route('finance.accounts.update', $account) : route('finance.accounts.store') }}" class="form card">
        @csrf
        @if ($account->exists) @method('PUT') @endif
        <div class="form-grid">
            <x-input name="name" label="Nom" :value="$account->name" required hint="Ex. Banque CBAO, Wave boutique, Caisse Thiès." />
            <x-select name="type" label="Type" :options="collect(App\Enums\TreasuryAccountType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" :value="$account->type" required />
            <x-input name="currency" label="Devise" :value="$account->currency" required maxlength="3" hint="Code à 3 lettres : XOF, EUR, USD…" />
            <x-input name="opening_balance" label="Solde d'ouverture" :value="App\Support\Format::quantity($account->opening_balance ?? 0)" inputmode="decimal" hint="Montant présent au démarrage." />
            <x-input name="opened_on" label="Date d'ouverture" type="date" :value="$account->opened_on?->format('Y-m-d') ?? $account->opened_on" />
            <x-input name="bank_name" label="Banque / opérateur" :value="$account->bank_name" />
            <x-input name="account_number" label="N° de compte / téléphone" :value="$account->account_number" />
        </div>
        <x-checkbox name="is_default" label="Compte proposé par défaut pour les encaissements" :checked="$account->is_default" />
        <x-checkbox name="is_active" label="Compte actif" :checked="$account->is_active ?? true" />
        <div class="form-actions">
            <a href="{{ $account->exists ? route('finance.accounts.show', $account) : route('finance.accounts.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>
@endsection
