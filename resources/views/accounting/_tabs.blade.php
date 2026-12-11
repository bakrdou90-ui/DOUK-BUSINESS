{{-- Onglets de la comptabilité --}}
<nav class="tabs" aria-label="Comptabilité">
    <a href="{{ route('accounting.entries.index') }}" @class(['tab', 'active' => request()->routeIs('accounting.entries.*')])>Journaux</a>
    <a href="{{ route('accounting.ledger') }}" @class(['tab', 'active' => request()->routeIs('accounting.ledger*')])>Grand livre</a>
    <a href="{{ route('accounting.trial-balance') }}" @class(['tab', 'active' => request()->routeIs('accounting.trial-balance*')])>Balance</a>
    <a href="{{ route('accounting.accounts.index') }}" @class(['tab', 'active' => request()->routeIs('accounting.accounts.*')])>Plan comptable</a>
</nav>
