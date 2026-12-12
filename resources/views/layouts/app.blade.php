<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('douk.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#1d4ed8">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app">
    <a href="#contenu" class="skip-link">Aller au contenu</a>


    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark">DB</span>
            <strong>{{ config('douk.name') }}</strong>
        </div>
        <nav class="sidebar-nav" aria-label="Menu principal">
            @foreach ($navigation as $section => $items)
                <p class="nav-section">{{ $section }}</p>
                @foreach ($items as $item)
                    @if ($item['route'] === null)
                        <span class="nav-link disabled" title="Disponible en phase {{ $item['phase'] }}">
                            <span class="nav-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                            <span>{{ $item['label'] }}</span>
                            <span class="badge">Bientôt</span>
                        </span>
                    @else
                        <a href="{{ route($item['route']) }}" @class(['nav-link', 'active' => $item['is_active']])>
                            <span class="nav-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                            <span>{{ $item['label'] }}</span>
                            @if (! empty($item['count']))<span class="nav-count" title="{{ $item['count_title'] ?? '' }}">{{ $item['count'] }}</span>@endif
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

            @if ($layoutCompany)
                <form method="GET" action="{{ route('search') }}" class="global-search" role="search" data-suggest-url="{{ route('search.suggest') }}">
                    <span class="global-search-icon" aria-hidden="true">⌕</span>
                    <input type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Rechercher un client, produit, facture… (/)"
                        aria-label="Rechercher dans l'entreprise" autocomplete="off" maxlength="100" data-global-search
                        role="combobox" aria-expanded="false" aria-controls="global-search-results" aria-autocomplete="list">
                    <div class="global-search-panel" id="global-search-results" role="listbox" hidden></div>
                </form>
            @endif

            @if ($layoutCompany)
                <div class="company-menu" data-dropdown>
                    <button type="button" class="company-button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                        <span class="company-label">Entreprise</span>
                        <strong>{{ $layoutCompany->name }}</strong>
                        @if ($switchableCompanies->count() > 1)<span aria-hidden="true">▾</span>@endif
                    </button>
                    @if ($switchableCompanies->count() > 1)
                        <div class="dropdown dropdown-left" role="menu">
                            <div class="dropdown-header"><strong>Changer d'entreprise</strong></div>
                            @foreach ($switchableCompanies as $company)
                                <form method="POST" action="{{ route('companies.switch', $company) }}">
                                    @csrf
                                    <button type="submit" @class(['dropdown-item', 'dropdown-item-neutral', 'current' => $company->is($layoutCompany)]) role="menuitem">
                                        {{ $company->name }} @if ($company->is($layoutCompany))✓@endif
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
                        @if ($layoutRole)<small>{{ $layoutRole }}</small>@endif
                    </div>
                    <a href="{{ route('profile.edit') }}" class="dropdown-item dropdown-item-neutral" role="menuitem">Mon profil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item" role="menuitem">Se déconnecter</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content" id="contenu" tabindex="-1">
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
