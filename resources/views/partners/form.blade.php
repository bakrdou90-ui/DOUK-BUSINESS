@extends('layouts.app')

@section('title', $partner->exists ? 'Modifier '.$partner->name : $labels['new'])

@section('content')
    <x-page-header :title="$partner->exists ? $partner->name : $labels['new']" :subtitle="$partner->exists ? 'Code '.$partner->code : null" />

    <form method="POST" action="{{ $partner->exists ? route($labels['route'].'.update', $partner) : route($labels['route'].'.store') }}" class="card form">
        @csrf
        @if ($partner->exists) @method('PUT') @endif

        <h3 class="form-section">Identité</h3>
        <div class="form-grid">
            <x-input name="name" label="Nom ou raison sociale" :value="$partner->name" required class="span-2" />
            <x-select name="type" label="Type" :options="collect(App\Enums\CustomerType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" :value="$partner->type" required />
            <x-input name="code" label="Code" :value="$partner->code" hint="Laisser vide pour un code automatique." />
            <x-input name="tax_id" label="NINEA / NIF" :value="$partner->tax_id" />
            <x-input name="contact_name" label="Personne à contacter" :value="$partner->contact_name" />
        </div>

        <h3 class="form-section">Coordonnées</h3>
        <div class="form-grid">
            <x-input name="phone" label="Téléphone" type="tel" :value="$partner->phone" />
            <x-input name="email" label="E-mail" type="email" :value="$partner->email" />
            <x-input name="address" label="Adresse" :value="$partner->address" class="span-2" />
            <x-input name="city" label="Ville" :value="$partner->city" />
        </div>

        <h3 class="form-section">Conditions commerciales</h3>
        <div class="form-grid">
            <x-input name="payment_terms" label="Délai de paiement (jours)" :value="$partner->payment_terms" inputmode="numeric" hint="0 = paiement comptant." />
            @if ($labels['route'] === 'customers')
                <x-input name="credit_limit" label="Plafond de crédit ({{ $currentCompany->currency }})" :value="$partner->credit_limit" inputmode="decimal" hint="0 = pas de plafond." />
            @endif
        </div>

        <x-textarea name="notes" label="Notes internes" :value="$partner->notes" />
        <x-checkbox name="is_active" label="{{ ucfirst($labels['singular']) }} actif" :checked="$partner->exists ? $partner->is_active : true" />

        <div class="form-actions">
            <a href="{{ $partner->exists ? route($labels['route'].'.show', $partner) : route($labels['route'].'.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
        </div>
    </form>
@endsection
