@extends('layouts.app')

@section('title', 'Recherche')

@section('content')
    <x-page-header title="Recherche" subtitle="Clients, fournisseurs, produits, devis, commandes, factures, paiements et personnel de l'entreprise active." />

    <div class="card">
        <form method="GET" action="{{ route('search') }}" class="search-bar" role="search">
            <input type="search" name="q" value="{{ $term }}" placeholder="Nom, numéro de document, téléphone, référence…" class="input" aria-label="Rechercher" autofocus>
            <input type="hidden" name="direct" value="0">
            <button type="submit" class="btn btn-primary">Rechercher</button>
        </form>

        @if ($term === '')
            <p class="empty">Saisissez au moins 2 caractères. Astuce : appuyez sur <kbd>/</kbd> depuis n'importe quelle page pour rechercher.</p>
        @elseif ($tooShort)
            <p class="empty">Saisissez au moins 2 caractères.</p>
        @elseif ($groups->isEmpty())
            <p class="empty">Aucun résultat pour « {{ $term }} ».</p>
        @endif
    </div>

    @foreach ($groups as $group)
        <section class="card search-group">
            <div class="search-group-header">
                <h3>{{ $group['label'] }} <span class="text-muted">({{ count($group['items']) }}@if (count($group['items']) >= 6)+@endif)</span></h3>
                @if ($group['more'])
                    <a href="{{ $group['more'] }}">Voir tout →</a>
                @endif
            </div>
            <ul class="search-results">
                @foreach ($group['items'] as $item)
                    <li>
                        <a href="{{ $item['url'] }}">
                            <strong>{{ $item['title'] }}</strong>
                            <small class="text-muted">{{ $item['subtitle'] }}</small>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
@endsection
