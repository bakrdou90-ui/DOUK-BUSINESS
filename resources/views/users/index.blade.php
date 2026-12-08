@extends('layouts.app')

@section('title', 'Utilisateurs')

@section('content')
    <x-page-header title="Utilisateurs" subtitle="Tous les comptes de la plateforme (super administrateur).">
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">+ Nouvel utilisateur</a>
    </x-page-header>

    <section class="card">
        <x-search placeholder="Nom ou e-mail…" />
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead>
                    <tr><th>Nom</th><th>E-mail</th><th>Entreprises</th><th>Statut</th><th>Dernière connexion</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <strong>{{ $user->name }}</strong>
                                @if ($user->isSuperAdmin())<span class="pill pill-info">Super admin</span>@endif
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->companies_count }}</td>
                            <td>
                                @if ($user->isActive())
                                    <span class="pill pill-success">Actif</span>
                                @else
                                    <span class="pill pill-danger">Suspendu</span>
                                @endif
                            </td>
                            <td>{{ $user->last_login_at ? App\Support\Format::datetime($user->last_login_at) : 'Jamais' }}</td>
                            <td class="text-right"><a href="{{ route('admin.users.edit', $user) }}" class="btn btn-light btn-sm">Modifier</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun utilisateur trouvé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </section>
@endsection
