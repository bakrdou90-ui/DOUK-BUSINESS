@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
    <section class="welcome card">
        <div>
            <h2>Bonjour {{ $user->name }} 👋</h2>
            <p class="text-muted">
                Vous travaillez sur <strong>{{ $company->name }}</strong>
                ({{ $user->isSuperAdmin() ? 'super administrateur' : $user->roleIn($company)?->label() }}).
            </p>
        </div>
        <div class="page-actions">
            @can('stock.manage')
                <a href="{{ route('stock.movements.create') }}" class="btn btn-light">Mouvement de stock</a>
            @endcan
            @can('products.manage')<a href="{{ route('products.create') }}" class="btn btn-light">+ Produit</a>@endcan
            @can('sales.manage')
                <a href="{{ route('sales.quotes.create') }}" class="btn btn-light">+ Devis</a>
                <a href="{{ route('sales.orders.create') }}" class="btn btn-primary">+ Commande</a>
            @endcan
        </div>
    </section>

    @if ($onboarding)
        @php($doneCount = collect($onboarding)->where('done', true)->count())
        <section class="card onboarding">
            <div class="card-header">
                <h3 class="card-title">Bien démarrer avec {{ $company->name }}</h3>
                <span class="text-muted">{{ $doneCount }} / {{ count($onboarding) }} étapes</span>
            </div>
            <ol class="checklist">
                @foreach ($onboarding as $i => $step)
                    <li @class(['done' => $step['done']])>
                        <span class="step">{{ $step['done'] ? '✓' : $i + 1 }}</span>
                        <span class="text">{{ $step['label'] }}</span>
                        @unless ($step['done'])<a href="{{ $step['url'] }}" class="link-small">Commencer →</a>@endunless
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <section class="grid grid-4">
        <a href="{{ route('companies.index') }}" class="card stat stat-link">
            <span class="stat-label">Entreprises accessibles</span>
            <strong class="stat-value">{{ $stats['companies'] }}</strong>
            <span class="stat-note">Changer depuis le menu en haut</span>
        </a>
        @if ($stats['products'] !== null)
            <a href="{{ route('products.index') }}" class="card stat stat-link">
                <span class="stat-label">Produits actifs</span>
                <strong class="stat-value">{{ App\Support\Format::number($stats['products']) }}</strong>
                <span class="stat-note">Catalogue</span>
            </a>
        @endif
        @if ($stats['low_stock'] !== null)
            <a href="{{ route('products.index', ['filter' => 'low']) }}" class="card stat stat-link">
                <span class="stat-label">Alertes de stock</span>
                <strong @class(['stat-value', 'stock-low' => $stats['low_stock'] > 0])>{{ $stats['low_stock'] }}</strong>
                <span class="stat-note">Produits sous le seuil</span>
            </a>
            <article class="card stat">
                <span class="stat-label">Valeur du stock</span>
                <strong class="stat-value">{{ App\Support\Format::money($stats['stock_value'], $company->currency) }}</strong>
                <span class="stat-note">Au prix d'achat</span>
            </article>
        @endif
    </section>

    @if ($finance)
        <section class="grid grid-4">
            @isset($finance['treasury'])
                <a href="{{ route('finance.accounts.index') }}" class="card stat stat-link">
                    <span class="stat-label">Trésorerie disponible</span>
                    <strong class="stat-value">{{ App\Support\Format::money($finance['treasury'], $company->currency) }}</strong>
                    <span class="stat-note">Caisses, banques, mobile money</span>
                </a>
            @endisset
            @isset($finance['receivables'])
                <a href="{{ route('reports.aging') }}" class="card stat stat-link">
                    <span class="stat-label">Créances clients</span>
                    <strong class="stat-value">{{ App\Support\Format::money($finance['receivables'], $company->currency) }}</strong>
                    <span class="stat-note">Factures à encaisser</span>
                </a>
                <a href="{{ route('invoices.index', ['status' => 'overdue']) }}" class="card stat stat-link">
                    <span class="stat-label">Dont en retard</span>
                    <strong @class(['stat-value', 'amount-out' => $finance['overdue'] > 0])>{{ App\Support\Format::money($finance['overdue'], $company->currency) }}</strong>
                    <span class="stat-note">Échéance dépassée</span>
                </a>
            @endisset
            @isset($finance['payables'])
                <a href="{{ route('reports.aging', ['side' => 'suppliers']) }}" class="card stat stat-link">
                    <span class="stat-label">Dettes fournisseurs</span>
                    <strong class="stat-value">{{ App\Support\Format::money($finance['payables'], $company->currency) }}</strong>
                    <span class="stat-note">Factures à payer</span>
                </a>
            @endisset
        </section>

        <div class="grid grid-2">
            @isset($finance['revenue'])
                <section class="card">
                    <div class="card-header">
                        <h3 class="card-title">Chiffre d'affaires HT — 12 mois</h3>
                        @can('reports.view')<a href="{{ route('reports.sales', ['by' => 'month']) }}" class="link-small">Détail →</a>@endcan
                    </div>
                    <x-bar-chart :labels="$finance['revenue']->pluck('label')->all()" :series="[['name' => 'CA HT', 'values' => $finance['revenue']->pluck('value')->all()]]" title="Chiffre d'affaires des 12 derniers mois" :width="520" :height="260" />
                </section>
            @endisset
            @isset($finance['cashflow'])
                <section class="card">
                    <div class="card-header">
                        <h3 class="card-title">Encaissements et décaissements — 6 mois</h3>
                        @can('reports.view')<a href="{{ route('reports.cash-flow') }}" class="link-small">Détail →</a>@endcan
                    </div>
                    <x-bar-chart :labels="$finance['cashflow']->pluck('short')->all()"
                                 :series="[['name' => 'Encaissements', 'values' => $finance['cashflow']->pluck('in')->all()], ['name' => 'Décaissements', 'values' => $finance['cashflow']->pluck('out')->all()]]"
                                 title="Encaissements et décaissements des 6 derniers mois" :width="480" :height="260" />
                </section>
            @endisset
        </div>
    @endif

    @if ($stats['sales_month'] !== null)
        <section class="grid grid-4">
            <a href="{{ route('sales.orders.index', ['from' => now(App\Support\Format::timezone())->startOfMonth()->toDateString()]) }}" class="card stat stat-link">
                <span class="stat-label">Commandes du mois</span>
                <strong class="stat-value">{{ App\Support\Format::money($stats['sales_month'], $company->currency) }}</strong>
                <span class="stat-note">Confirmées, TTC</span>
            </a>
            <a href="{{ route('sales.orders.index', ['status' => 'confirmed']) }}" class="card stat stat-link">
                <span class="stat-label">Commandes à livrer</span>
                <strong @class(['stat-value', 'stock-low' => $stats['orders_to_deliver'] > 0])>{{ $stats['orders_to_deliver'] }}</strong>
                <span class="stat-note">Confirmées ou livrées en partie</span>
            </a>
            <a href="{{ route('sales.quotes.index', ['status' => 'sent']) }}" class="card stat stat-link">
                <span class="stat-label">Devis en cours</span>
                <strong class="stat-value">{{ $stats['open_quotes'] }}</strong>
                <span class="stat-note">Brouillons et envoyés</span>
            </a>
            <a href="{{ route('customers.index') }}" class="card stat stat-link">
                <span class="stat-label">Clients</span>
                <strong class="stat-value">{{ $stats['customers'] }}</strong>
                <span class="stat-note">Actifs</span>
            </a>
        </section>

        <section class="card">
            <div class="card-header">
                <h3 class="card-title">Dernières ventes</h3>
                <a href="{{ route('sales.orders.index') }}" class="link-small">Toutes les commandes →</a>
            </div>
            @include('sales._list', ['sales' => $recentSales, 'showCustomer' => true, 'showType' => true])
        </section>
    @endif

    @can('stock.view')
        <div class="grid grid-2">
            <section class="card">
                <div class="card-header">
                    <h3 class="card-title">Produits en stock bas</h3>
                    <a href="{{ route('products.index', ['filter' => 'low']) }}" class="link-small">Voir tout →</a>
                </div>
                <table class="table table-stack">
                    <thead><tr><th>Produit</th><th class="text-right">Stock</th><th class="text-right">Seuil</th></tr></thead>
                    <tbody>
                        @forelse ($lowStockProducts as $product)
                            <tr>
                                <td><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></td>
                                <td class="text-right stock-low">{{ App\Support\Format::quantity($product->stock_total) }} {{ $product->unit }}</td>
                                <td class="text-right">{{ App\Support\Format::quantity($product->min_stock) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Aucune alerte. 👍</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="card">
                <div class="card-header">
                    <h3 class="card-title">Derniers mouvements</h3>
                    <a href="{{ route('stock.movements.index') }}" class="link-small">Historique →</a>
                </div>
                <table class="table table-stack">
                    <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th class="text-right">Qté</th></tr></thead>
                    <tbody>
                        @forelse ($recentMovements as $movement)
                            <tr>
                                <td>{{ App\Support\Format::datetime($movement->created_at, 'd/m H:i') }}</td>
                                <td>{{ $movement->product->name }}</td>
                                <td>{{ $movement->type->label() }}</td>
                                <td class="text-right {{ $movement->quantity >= 0 ? 'qty-in' : 'qty-out' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ App\Support\Format::quantity($movement->quantity) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">Aucun mouvement.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    @endcan

    <section class="card">
        <h3 class="card-title">Vos dernières connexions</h3>
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Date</th><th>Canal</th><th>Adresse IP</th><th>Résultat</th></tr></thead>
                <tbody>
                    @forelse ($recentLogins as $login)
                        <tr>
                            <td>{{ App\Support\Format::datetime($login->created_at) }}</td>
                            <td>{{ $login->channel === App\Enums\LoginChannel::Api ? 'Mobile / API' : 'Web' }}</td>
                            <td>{{ $login->ip_address }}</td>
                            <td>@if ($login->successful)<span class="pill pill-success">Réussie</span>@else<span class="pill pill-danger">Échouée</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Aucune connexion enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
