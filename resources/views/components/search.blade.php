@props(['placeholder' => 'Rechercher…'])
<form method="GET" class="search-bar">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="input" aria-label="Rechercher">
    {{ $slot }}
    <button type="submit" class="btn btn-light">Filtrer</button>
    @if (request()->query())
        <a href="{{ url()->current() }}" class="btn btn-link">Réinitialiser</a>
    @endif
</form>
