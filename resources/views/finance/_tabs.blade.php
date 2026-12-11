{{-- Onglets de la trésorerie --}}
<nav class="tabs" aria-label="Trésorerie">
    <a href="{{ route('finance.accounts.index') }}" @class(['tab', 'active' => request()->routeIs('finance.accounts.*')])>Comptes</a>
    <a href="{{ route('finance.payments.index') }}" @class(['tab', 'active' => request()->routeIs('finance.payments.*')])>Opérations</a>
    <a href="{{ route('finance.balances.index') }}" @class(['tab', 'active' => request()->routeIs('finance.balances.*')])>Soldes clients / fournisseurs</a>
    <a href="{{ route('finance.categories.index') }}" @class(['tab', 'active' => request()->routeIs('finance.categories.*')])>Catégories</a>
    <a href="{{ route('finance.rates.index') }}" @class(['tab', 'active' => request()->routeIs('finance.rates.*')])>Taux de change</a>
</nav>
