@extends('layouts.app')

@section('title', 'Membres')

@section('content')
    <x-page-header title="Membres de {{ $company->name }}" subtitle="Les personnes qui ont accès à cette entreprise et leur rôle.">
        @can('members.manage')
            <a href="{{ route('members.create') }}" class="btn btn-primary">+ Ajouter un membre</a>
        @endcan
    </x-page-header>

    <section class="card">
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead>
                    <tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Accès</th><th>Dernière connexion</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td><strong>{{ $member->name }}</strong></td>
                            <td>{{ $member->email }}</td>
                            <td>{{ $member->pivot->role->label() }}</td>
                            <td>
                                @if ($member->pivot->is_active && $member->isActive())
                                    <span class="pill pill-success">Actif</span>
                                @else
                                    <span class="pill pill-danger">Désactivé</span>
                                @endif
                            </td>
                            <td>{{ $member->last_login_at ? App\Support\Format::datetime($member->last_login_at) : 'Jamais' }}</td>
                            <td class="text-right actions">
                                @can('members.manage')
                                    <a href="{{ route('members.edit', $member->pivot->id) }}" class="btn btn-light btn-sm">Modifier</a>
                                    @if (! auth()->user()->is($member))
                                        <form method="POST" action="{{ route('members.destroy', $member->pivot->id) }}" class="inline" data-confirm="Retirer {{ $member->name }} de l'entreprise ?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger-light btn-sm">Retirer</button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun membre.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $members->links() }}
    </section>

    <section class="card">
        <h3 class="card-title">Rôles et permissions</h3>
        <div class="table-wrapper">
            <table class="table table-compact">
                <thead>
                    <tr>
                        <th>Permission</th>
                        @foreach (App\Enums\CompanyRole::cases() as $role)<th class="text-center">{{ $role->label() }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (App\Enums\Permission::cases() as $permission)
                        <tr>
                            <td>{{ $permission->label() }}</td>
                            @foreach (App\Enums\CompanyRole::cases() as $role)
                                <td class="text-center">{!! $role->can($permission) ? '<span class="check">✓</span>' : '<span class="text-muted">—</span>' !!}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
