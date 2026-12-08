@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
    <section class="welcome card">
        <div>
            <h2>Bonjour {{ $user->name }} 👋</h2>
            <p class="text-muted">
                Bienvenue sur {{ config('douk.name') }}.
                @if ($user->isSuperAdmin())
                    Vous êtes connecté en tant que <strong>super administrateur</strong>.
                @endif
            </p>
        </div>
    </section>

    <section class="grid grid-4">
        <article class="card stat">
            <span class="stat-label">Entreprises</span>
            <strong class="stat-value">—</strong>
            <span class="stat-note">Phase 2</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Produits</span>
            <strong class="stat-value">—</strong>
            <span class="stat-note">Phase 3</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Ventes du mois</span>
            <strong class="stat-value">—</strong>
            <span class="stat-note">Phase 4</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Trésorerie</span>
            <strong class="stat-value">—</strong>
            <span class="stat-note">Phase 6</span>
        </article>
    </section>

    <section class="card">
        <h3 class="card-title">Vos dernières connexions</h3>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Canal</th>
                        <th>Adresse IP</th>
                        <th>Résultat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentLogins as $login)
                        <tr>
                            <td>{{ $login->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $login->channel === \App\Enums\LoginChannel::Api ? 'Mobile / API' : 'Web' }}</td>
                            <td>{{ $login->ip_address }}</td>
                            <td>
                                @if ($login->successful)
                                    <span class="pill pill-success">Réussie</span>
                                @else
                                    <span class="pill pill-danger">Échouée</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Aucune connexion enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
