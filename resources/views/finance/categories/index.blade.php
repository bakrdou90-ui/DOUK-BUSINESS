@extends('layouts.app')

@section('title', 'Catégories de recettes et dépenses')

@section('content')
    <x-page-header title="Catégories" subtitle="Pour classer les recettes et dépenses qui ne sont pas des factures." />

    @include('finance._tabs')

    <div class="grid grid-2">
        @foreach (['out' => 'Dépenses', 'in' => 'Recettes'] as $direction => $title)
            <section class="card">
                <h3 class="card-title">{{ $title }}</h3>
                <table class="table">
                    <tbody>
                        @forelse ($categories->get($direction, collect()) as $category)
                            <tr>
                                <td @class(['text-muted' => ! $category->is_active])>{{ $category->name }}@unless ($category->is_active) (désactivée)@endunless</td>
                                <td class="text-right text-muted">{{ $category->payments_count }} opération(s)</td>
                                <td class="actions">
                                    @can('update', $category)
                                        <form method="POST" action="{{ route('finance.categories.toggle', $category) }}" class="inline">@csrf
                                            <button class="btn btn-link btn-sm">{{ $category->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty">Aucune catégorie.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @can('create', App\Models\TransactionCategory::class)
                    <form method="POST" action="{{ route('finance.categories.store') }}" class="search-bar">
                        @csrf
                        <input type="hidden" name="direction" value="{{ $direction }}">
                        <input type="text" name="name" class="input" placeholder="Nouvelle catégorie" maxlength="255" required aria-label="Nouvelle catégorie de {{ mb_strtolower($title) }}">
                        <button class="btn btn-light">Ajouter</button>
                    </form>
                @endcan
            </section>
        @endforeach
    </div>
    @error('name')<div class="alert alert-danger">{{ $message }}</div>@enderror
@endsection
