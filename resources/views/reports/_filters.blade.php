{{-- Période d'un rapport : préréglages + dates libres ; $extra = champs cachés à conserver --}}
<div class="presets" aria-label="Périodes rapides">
    @foreach (['month' => 'Ce mois', 'last_month' => 'Mois dernier', 'quarter' => 'Ce trimestre', '' => 'Cette année', 'last_year' => 'Année dernière'] as $range => $text)
        <a href="{{ request()->fullUrlWithQuery(['range' => $range ?: null, 'from' => null, 'to' => null, 'export' => null, 'page' => null]) }}"
           @class(['btn btn-sm', 'btn-primary' => request('range', '') === $range && ! request('from'), 'btn-light' => ! (request('range', '') === $range && ! request('from'))])>{{ $text }}</a>
    @endforeach
</div>
<form method="GET" class="search-bar">
    @foreach ($extra ?? [] as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <label>Du <input type="date" name="from" value="{{ $from }}" class="input input-auto"></label>
    <label>Au <input type="date" name="to" value="{{ $to }}" class="input input-auto"></label>
    <button class="btn btn-light">Afficher</button>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'from' => $from, 'to' => $to, 'range' => null]) }}" class="btn btn-light">⬇ Exporter</a>
</form>
