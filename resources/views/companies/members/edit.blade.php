@extends('layouts.app')

@section('title', 'Modifier un membre')

@section('content')
    <x-page-header :title="$memberUser->name" :subtitle="$memberUser->email" />

    <form method="POST" action="{{ route('members.update', $member) }}" class="card form form-narrow">
        @csrf @method('PUT')
        <x-select name="role" label="Rôle" :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" :value="$member->role" required />
        <x-checkbox name="is_active" label="Accès actif à cette entreprise" :checked="$member->is_active" />

        <div class="form-actions">
            <a href="{{ route('members.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
        </div>
    </form>
@endsection
