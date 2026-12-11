{{-- Choix de la période des états comptables --}}
<form method="GET" class="search-bar">
    @isset($accounts)
        <select name="account" class="input" aria-label="Compte">
            @foreach ($accounts as $option)
                <option value="{{ $option->id }}" @selected($account?->id === $option->id)>{{ $option->code }} — {{ $option->name }}</option>
            @endforeach
        </select>
    @endisset
    <label>Du <input type="date" name="from" value="{{ $from }}" class="input input-auto"></label>
    <label>Au <input type="date" name="to" value="{{ $to }}" class="input input-auto"></label>
    <button class="btn btn-light">Afficher</button>
</form>
