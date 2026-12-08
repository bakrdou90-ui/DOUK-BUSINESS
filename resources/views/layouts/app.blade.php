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
        // Menu principal. Les modules non encore livrés sont affichés comme « bientôt ».
        $menu = [
            ['label' => 'Tableau de bord', 'route' => 'dashboard', 'icon' => '▦'],
            ['label' => 'Entreprises', 'route' => null, 'icon' => '🏢', 'phase' => 2],
            ['label' => 'Utilisateurs', 'route' => null, 'icon' => '👥', 'phase' => 2],
            ['label' => 'Produits et stocks', 'route' => null, 'icon' => '📦', 'phase' => 3],
            ['label' => 'Ventes', 'route' => null, 'icon' => '🧾', 'phase' => 4],
            ['label' => 'Achats', 'route' => null, 'icon' => '🛒', 'phase' => 5],
            ['label' => 'Finances', 'route' => null, 'icon' => '💰', 'phase' => 6],
            ['label' => 'Comptabilité', 'route' => null, 'icon' => '📒', 'phase' => 7],
            ['label' => 'Ressources humaines', 'route' => null, 'icon' => '🧑‍💼', 'phase' => 7],
            ['label' => 'Rapports', 'route' => null, 'icon' => '📈', 'phase' => 8],
        ];
    @endphp

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark">DB</span>
            <strong>{{ config('douk.name') }}</strong>
        </div>
        <nav class="sidebar-nav" aria-label="Menu principal">
            @foreach ($menu as $item)
                @if ($item['route'])
                    <a href="{{ route($item['route']) }}" @class(['nav-link', 'active' => request()->routeIs($item['route'].'*')])>
                        <span class="nav-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @else
                    <span class="nav-link disabled" title="Disponible en phase {{ $item['phase'] }}">
                        <span class="nav-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                        <span class="badge">Bientôt</span>
                    </span>
                @endif
            @endforeach
        </nav>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-button menu-toggle" data-sidebar-toggle aria-controls="sidebar" aria-label="Ouvrir le menu">☰</button>
            <h1 class="page-title">@yield('title')</h1>

            <div class="user-menu" data-dropdown>
                <button type="button" class="user-button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                    <span class="avatar">{{ auth()->user()->initials() }}</span>
                    <span class="user-name">{{ auth()->user()->name }}</span>
                </button>
                <div class="dropdown" role="menu">
                    <div class="dropdown-header">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->email }}</small>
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
