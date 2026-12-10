<?php

namespace App\Enums;

/**
 * Liste des permissions de l'ERP. Chaque rôle d'entreprise reçoit un ensemble de permissions
 * (voir CompanyRole::permissions()). Les nouveaux modules ajoutent leurs permissions ici.
 */
enum Permission: string
{
    // Entreprise et membres
    case CompanyUpdate = 'company.update';
    case MembersView = 'members.view';
    case MembersManage = 'members.manage';

    // Produits et stocks
    case ProductsView = 'products.view';
    case ProductsManage = 'products.manage';
    case StockView = 'stock.view';
    case StockManage = 'stock.manage';
    case WarehousesManage = 'warehouses.manage';

    // Ventes (clients, devis, commandes, livraisons) et achats (fournisseurs)
    case SalesView = 'sales.view';
    case SalesManage = 'sales.manage';
    case PurchasesView = 'purchases.view';
    case PurchasesManage = 'purchases.manage';

    // Modules suivants (réservés)
    case FinanceView = 'finance.view';
    case FinanceManage = 'finance.manage';
    case AccountingView = 'accounting.view';
    case AccountingManage = 'accounting.manage';
    case HrView = 'hr.view';
    case HrManage = 'hr.manage';
    case ReportsView = 'reports.view';

    // Sécurité
    case AuditView = 'audit.view';

    public function label(): string
    {
        return match ($this) {
            self::CompanyUpdate => 'Modifier l\'entreprise',
            self::MembersView => 'Voir les membres',
            self::MembersManage => 'Gérer les membres',
            self::ProductsView => 'Voir les produits',
            self::ProductsManage => 'Gérer les produits',
            self::StockView => 'Voir les stocks',
            self::StockManage => 'Mouvements de stock',
            self::WarehousesManage => 'Gérer les dépôts',
            self::SalesView => 'Voir les ventes',
            self::SalesManage => 'Gérer les ventes',
            self::PurchasesView => 'Voir les achats',
            self::PurchasesManage => 'Gérer les achats',
            self::FinanceView => 'Voir les finances',
            self::FinanceManage => 'Gérer les finances',
            self::AccountingView => 'Voir la comptabilité',
            self::AccountingManage => 'Gérer la comptabilité',
            self::HrView => 'Voir les RH',
            self::HrManage => 'Gérer les RH',
            self::ReportsView => 'Voir les rapports',
            self::AuditView => 'Voir le journal d\'audit',
        };
    }
}
