@extends('layouts.app')

@section('title', $user->exists ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur')

@section('content')
    <x-page-header :title="$user->exists ? $user->name : 'Nouvel utilisateur'" />

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card form">
        @csrf
        @if ($user->exists) @method('PUT') @endif

        <div class="form-grid">
            <x-input name="name" label="Nom complet" :value="$user->name" required />
            <x-input name="email" type="email" label="E-mail" :value="$user->email" required />
            <x-input name="phone" label="Téléphone" :value="$user->phone" />
            <x-select name="locale" label="Langue" :options="['fr' => 'Français', 'en' => 'English']" :value="$user->locale ?? 'fr'" required />
            <x-input name="password" type="password" label="Mot de passe" :required="! $user->exists" autocomplete="new-password"
                     :hint="$user->exists ? 'Laisser vide pour ne pas le changer.' : '8 caractères minimum, avec lettres et chiffres.'" />
            <x-input name="password_confirmation" type="password" label="Confirmer le mot de passe" autocomplete="new-password" />
            <x-select name="status" label="Statut" :options="collect(App\Enums\UserStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" :value="$user->status ?? 'active'" required />
            <x-checkbox name="is_super_admin" label="Super administrateur (accès à toutes les entreprises)" :checked="$user->is_super_admin" />
        </div>

        <div class="form-actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
        </div>
    </form>
@endsection
