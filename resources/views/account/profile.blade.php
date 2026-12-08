@extends('layouts.app')

@section('title', 'Mon profil')

@section('content')
    <x-page-header title="Mon profil" subtitle="Vos informations, votre mot de passe et vos appareils connectés." />

    <div class="grid grid-2">
        <form method="POST" action="{{ route('profile.update') }}" class="card form">
            @csrf @method('PUT')
            <h3 class="card-title">Informations personnelles</h3>
            <x-input name="name" label="Nom complet" :value="$user->name" required autocomplete="name" />
            <x-input name="email" type="email" label="Adresse e-mail" :value="$user->email" required autocomplete="email" />
            <x-input name="phone" label="Téléphone" :value="$user->phone" autocomplete="tel" />
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
            </div>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card form">
            @csrf @method('PUT')
            <h3 class="card-title">Changer le mot de passe</h3>
            <x-input name="current_password" type="password" label="Mot de passe actuel" required autocomplete="current-password" />
            <x-input name="password" type="password" label="Nouveau mot de passe" required autocomplete="new-password" hint="8 caractères minimum, avec des lettres et des chiffres." />
            <x-input name="password_confirmation" type="password" label="Confirmer le nouveau mot de passe" required autocomplete="new-password" />
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-loading-text="Modification…">Changer le mot de passe</button>
            </div>
        </form>
    </div>

    <div class="grid grid-2">
        <section class="card">
            <h3 class="card-title">Appareils mobiles connectés</h3>
            <div class="table-wrapper">
                <table class="table table-stack">
                    <thead><tr><th>Appareil</th><th>Dernière utilisation</th><th>Expire le</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($tokens as $token)
                            <tr>
                                <td data-label="Appareil"><strong>{{ $token->name }}</strong></td>
                                <td data-label="Dernière utilisation">{{ $token->last_used_at ? App\Support\Format::datetime($token->last_used_at) : 'Jamais' }}</td>
                                <td data-label="Expire le">{{ App\Support\Format::date($token->expires_at) }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('profile.tokens.destroy', $token->id) }}" data-confirm="Déconnecter l'appareil « {{ $token->name }} » ?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger-light btn-sm">Déconnecter</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">Aucun appareil mobile connecté.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h3 class="card-title">Sessions et accès</h3>
            <p>
                @if ($otherSessions > 0)
                    Votre compte est ouvert dans <strong>{{ $otherSessions }}</strong> autre(s) navigateur(s).
                @else
                    Aucune autre session web ouverte.
                @endif
            </p>
            @if ($otherSessions > 0)
                <form method="POST" action="{{ route('profile.sessions.destroy') }}" data-confirm="Fermer toutes vos autres sessions ?">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-light">Fermer les autres sessions</button>
                </form>
            @endif

            <h4 class="form-section">Mes entreprises</h4>
            <ul class="plain-list">
                @forelse ($memberships as $company)
                    <li><strong>{{ $company->name }}</strong> — {{ $company->pivot->role->label() }}@unless ($company->pivot->is_active) <span class="pill pill-muted">accès désactivé</span>@endunless</li>
                @empty
                    <li class="text-muted">{{ $user->isSuperAdmin() ? 'Super administrateur : accès à toutes les entreprises.' : 'Aucune entreprise.' }}</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
