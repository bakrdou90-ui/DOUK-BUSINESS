<?php

use App\Enums\Permission;

/*
| Menu principal. Pour ajouter un module : une ligne ici, ses routes dans routes/web/<module>.php.
|
| label       libellé affiché
| route       nom de la route (null = module pas encore livré)
| icon        icône
| permission  Permission requise dans l'entreprise active (null = tout membre)
| active      motif des routes qui allument l'élément
| phase       phase de livraison prévue (pour les modules à venir)
| scope       'company' (entreprise active requise, par défaut) ou 'global'
| super_admin réservé au super administrateur
| badge       compteur affiché à droite (clé calculée dans AppLayoutComposer::badges())
*/
return [
    'Général' => [
        ['label' => 'Tableau de bord', 'route' => 'dashboard', 'icon' => '▦', 'active' => 'dashboard'],
        ['label' => 'Entreprises', 'route' => 'companies.index', 'icon' => '🏢', 'active' => 'companies.*', 'scope' => 'global'],
        ['label' => 'Membres et rôles', 'route' => 'members.index', 'icon' => '👥', 'permission' => Permission::MembersView, 'active' => 'members.*'],
    ],
    'Produits et stocks' => [
        ['label' => 'Produits', 'route' => 'products.index', 'icon' => '📦', 'permission' => Permission::ProductsView, 'active' => 'products.*', 'badge' => 'low_stock'],
        ['label' => 'Catégories', 'route' => 'categories.index', 'icon' => '🏷', 'permission' => Permission::ProductsView, 'active' => 'categories.*'],
        ['label' => 'Mouvements de stock', 'route' => 'stock.movements.index', 'icon' => '⇄', 'permission' => Permission::StockView, 'active' => 'stock.*'],
        ['label' => 'Dépôts', 'route' => 'warehouses.index', 'icon' => '🏬', 'permission' => Permission::StockView, 'active' => 'warehouses.*'],
    ],
    'Gestion commerciale' => [
        ['label' => 'Ventes', 'route' => null, 'icon' => '🧾', 'phase' => 4],
        ['label' => 'Achats', 'route' => null, 'icon' => '🛒', 'phase' => 5],
    ],
    'Finances et gestion' => [
        ['label' => 'Caisse et banques', 'route' => null, 'icon' => '💰', 'phase' => 6],
        ['label' => 'Comptabilité', 'route' => null, 'icon' => '📒', 'phase' => 7],
        ['label' => 'Ressources humaines', 'route' => null, 'icon' => '🧑‍💼', 'phase' => 7],
        ['label' => 'Rapports', 'route' => null, 'icon' => '📈', 'phase' => 8],
    ],
    'Administration' => [
        ['label' => 'Journal d\'audit', 'route' => 'audit.index', 'icon' => '🛡', 'permission' => Permission::AuditView, 'active' => 'audit.*'],
        ['label' => 'Utilisateurs', 'route' => 'admin.users.index', 'icon' => '🔐', 'active' => 'admin.users.*', 'scope' => 'global', 'super_admin' => true],
    ],
];
