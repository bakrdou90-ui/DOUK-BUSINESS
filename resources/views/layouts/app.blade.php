<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('douk.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app">
    @php
        $authUser = auth()->user();
        // Sur les pages hors entreprise (ex. liste des entreprises), on affiche quand même l'entreprise choisie.
        if (empty($currentCompany) && $authUser->canAccessCompany($authUser->currentCompany)) {
            $currentCompany = $authUser->currentCompany;
        }
        $hasCompany = ! empty($currentCompany);
        // Menu principal : [libellé, route, icône, permission requise, motif actif]. Route null = module à venir.
        $menu = [
            'Général' => [
                ['Tableau de bord', 'dashboard', '▦', null, 'dashboard'],
                ['Entreprises', 'companies.index', '🏢', null, 'companies.*'],
                ['Membres et rôles', 'members.index', '👥', 'members.view', 'members.*'],
            ],
            'Produits et stocks' => [
                ['Produits', 'products.index', '📦', 'products.view', 'products.*'],
                ['Catégories', 'categories.index', '🏷', 'products.view', 'categories.*'],
                ['Mouvements de stock', 'stock.movements.index', '⇄', 'stock.view', 'stock.*'],
                ['Dépôts', 'warehouses.index', '🏬', 'stock.view', 'warehouses.*'],
            ],
            'Gestion commerciale' => [
                ['Ventes', null, '🧾', null, null, 4],
                ['Achats', null, '🛒', null, null, 5],
            ],
            'Finances et gestion' => [
                ['Caisse et banques', null, '💰', null, null, 6],
                ['Comptabilité', null, '📒', null, null, 7],
                ['Ressources humaines', null, '🧑‍💼', null, null, 7],
                ['Rapports', null, '📈', null, null, 8],
            ],
        ];
        if ($authUser->isSuperAdmin()) {
            $menu['Administration'] = [['Utilisateurs', 'admin.users.index', '🔐', null, 'admin.users.*']];
        }
    @endphp

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark">DB</span>
            <strong>{{ config('douk.name') }}</strong>
        </div>
        <nav class="sidebar-nav" aria-label="Menu principal">
            @foreach ($menu as $section => $items)
                <p class="nav-section">{{ $section }}</p>
                @foreach ($items as $item)
                    @php([$label, $route, $icon, $permission, $pattern] = $item)
                    @if ($route === null)
                        <span class="nav-link disabled" title="Disponible en phase {{ $item[5] }}">
                            <span class="nav-icon" aria-hidden="true">{{ $icon }}</span>
                            <span>{{ $label }}</span>
                            <span class="badge">Bientôt</span>
                        </span>
                    @elseif (($permission === null || ($hasCompany && $authUser->can($permission))) && ($hasCompany || in_array($route, ['companies.index', 'admin.users.index'], true)))
                        <a href="{{ route($route) }}" @class(['nav-link', 'active' => request()->routeIs($pattern)])>
                            <span class="nav-icon" aria-hidden="true">{{ $icon }}</span>
                            <span>{{ $label }}</span>
                        </a>
                    @endif
                @endforeach
            @endforeach
        </nav>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-button menu-toggle" data-sidebar-toggle aria-controls="sidebar" aria-label="Ouvrir le menu">☰</button>
            <h1 class="page-title">@yield('title')</h1>

            @php($switchable = $authUser->accessibleCompanies()->limit(50)->get())
            @if ($hasCompany)
                <div class="company-menu" data-dropdown>
                    <button type="button" class="company-button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                        <span class="company-label">Entreprise</span>
                        <strong>{{ $currentCompany->name }}</strong>
                        @if ($switchable->count() > 1)<span aria-hidden="true">▾</span>@endif
                    </button>
                    @if ($switchable->count() > 1)
                        <div class="dropdown dropdown-left" role="menu">
                            <div class="dropdown-header"><strong>Changer d'entreprise</strong></div>
                            @foreach ($switchable as $company)
                                <form method="POST" action="{{ route('companies.switch', $company) }}">
                                    @csrf
                                    <button type="submit" @class(['dropdown-item', 'dropdown-item-neutral', 'current' => $company->is($currentCompany)]) role="menuitem">
                                        {{ $company->name }} @if ($company->is($currentCompany))✓@endif
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <div class="user-menu" data-dropdown>
                <button type="button" class="user-button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                    <span class="avatar">{{ auth()->user()->initials() }}</span>
                    <span class="user-name">{{ auth()->user()->name }}</span>
                </button>
                <div class="dropdown" role="menu">
                    <div class="dropdown-header">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->email }}</small>
                        @if ($hasCompany)
                            <small>{{ $authUser->isSuperAdmin() ? 'Super administrateur' : $authUser->roleIn($currentCompany)?->label() }}</small>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item" role="menuitem">Se déconnecter</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
