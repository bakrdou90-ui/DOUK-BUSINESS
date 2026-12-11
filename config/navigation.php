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
        ['label' => 'Clients', 'route' => 'customers.index', 'icon' => '🤝', 'permission' => Permission::SalesView, 'active' => 'customers.*'],
        ['label' => 'Devis', 'route' => 'sales.quotes.index', 'icon' => '📝', 'permission' => Permission::SalesView, 'active' => 'sales.quotes.*'],
        ['label' => 'Commandes clients', 'route' => 'sales.orders.index', 'icon' => '🧾', 'permission' => Permission::SalesView, 'active' => 'sales.orders.*', 'badge' => 'orders_to_deliver'],
        ['label' => 'Livraisons', 'route' => 'sales.deliveries.index', 'icon' => '🚚', 'permission' => Permission::SalesView, 'active' => 'sales.deliveries.*'],
        ['label' => 'Factures clients', 'route' => 'invoices.index', 'icon' => '💶', 'permission' => Permission::SalesView, 'active' => 'invoices.*', 'badge' => 'invoices_overdue'],
    ],
    'Achats' => [
        ['label' => 'Fournisseurs', 'route' => 'suppliers.index', 'icon' => '🏭', 'permission' => Permission::PurchasesView, 'active' => 'suppliers.*'],
        ['label' => 'Commandes fournisseurs', 'route' => 'purchases.orders.index', 'icon' => '🛒', 'permission' => Permission::PurchasesView, 'active' => 'purchases.orders.*', 'badge' => 'purchases_to_receive'],
        ['label' => 'Réceptions', 'route' => 'purchases.receipts.index', 'icon' => '📥', 'permission' => Permission::PurchasesView, 'active' => 'purchases.receipts.*'],
        ['label' => 'Factures fournisseurs', 'route' => 'supplier-invoices.index', 'icon' => '📄', 'permission' => Permission::PurchasesView, 'active' => 'supplier-invoices.*'],
    ],
    'Finances et gestion' => [
        ['label' => 'Caisse et banques', 'route' => 'finance.accounts.index', 'icon' => '💰', 'permission' => Permission::FinanceView, 'active' => 'finance.*'],
        ['label' => 'Comptabilité', 'route' => 'accounting.entries.index', 'icon' => '📒', 'permission' => Permission::AccountingView, 'active' => 'accounting.*'],
    ],
    'Ressources humaines' => [
        ['label' => 'Personnel', 'route' => 'hr.employees.index', 'icon' => '🧑‍💼', 'permission' => Permission::HrView, 'active' => 'hr.employees.*'],
        ['label' => 'Congés et absences', 'route' => 'hr.leaves.index', 'icon' => '🌴', 'permission' => Permission::HrView, 'active' => 'hr.leaves.*', 'badge' => 'leaves_pending'],
        ['label' => 'Paie', 'route' => 'hr.payslips.index', 'icon' => '💵', 'permission' => Permission::HrView, 'active' => ['hr.payslips.*', 'hr.contributions.*']],
    ],
    'Pilotage' => [
        ['label' => 'Rapports', 'route' => 'reports.index', 'icon' => '📈', 'permission' => Permission::ReportsView, 'active' => 'reports.*'],
    ],
    'Administration' => [
        ['label' => 'Journal d\'audit', 'route' => 'audit.index', 'icon' => '🛡', 'permission' => Permission::AuditView, 'active' => 'audit.*'],
        ['label' => 'Utilisateurs', 'route' => 'admin.users.index', 'icon' => '🔐', 'active' => 'admin.users.*', 'scope' => 'global', 'super_admin' => true],
        ['label' => 'Sauvegardes', 'route' => 'admin.backups.index', 'icon' => '💾', 'active' => 'admin.backups.*', 'scope' => 'global', 'super_admin' => true],
    ],
];
