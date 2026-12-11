<nav class="tabs" aria-label="Rapports">
    <a href="{{ route('reports.index') }}" @class(['tab', 'active' => request()->routeIs('reports.index')])>Tous les rapports</a>
    @can('sales.view')
        <a href="{{ route('reports.sales') }}" @class(['tab', 'active' => request()->routeIs('reports.sales')])>Ventes</a>
        <a href="{{ route('reports.margins') }}" @class(['tab', 'active' => request()->routeIs('reports.margins')])>Marges</a>
    @endcan
    @can('purchases.view')<a href="{{ route('reports.purchases') }}" @class(['tab', 'active' => request()->routeIs('reports.purchases')])>Achats</a>@endcan
    <a href="{{ route('reports.aging') }}" @class(['tab', 'active' => request()->routeIs('reports.aging')])>Créances et dettes</a>
    @can('stock.view')<a href="{{ route('reports.stock') }}" @class(['tab', 'active' => request()->routeIs('reports.stock')])>Stock</a>@endcan
    @can('finance.view')<a href="{{ route('reports.cash-flow') }}" @class(['tab', 'active' => request()->routeIs('reports.cash-flow')])>Trésorerie</a>@endcan
    @can('accounting.view')<a href="{{ route('reports.income-statement') }}" @class(['tab', 'active' => request()->routeIs('reports.income-statement')])>Résultat</a>@endcan
</nav>
