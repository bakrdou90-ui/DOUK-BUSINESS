<?php

namespace App\Enums;

/**
 * Rôle d'un utilisateur dans une entreprise donnée.
 * Un même utilisateur peut avoir des rôles différents dans plusieurs entreprises.
 */
enum CompanyRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Accountant = 'accountant';
    case Seller = 'seller';
    case Storekeeper = 'storekeeper';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Admin => 'Administrateur',
            self::Manager => 'Gérant',
            self::Accountant => 'Comptable',
            self::Seller => 'Vendeur',
            self::Storekeeper => 'Magasinier',
            self::Viewer => 'Lecture seule',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        $all = Permission::cases();

        return match ($this) {
            self::Owner, self::Admin => $all,
            self::Manager => array_values(array_filter($all, fn (Permission $p) => ! in_array($p, [
                Permission::CompanyUpdate, Permission::MembersManage, Permission::AccountingManage,
            ], true))),
            self::Accountant => [
                Permission::MembersView, Permission::ProductsView, Permission::StockView,
                Permission::SalesView, Permission::PurchasesView,
                Permission::FinanceView, Permission::FinanceManage,
                Permission::AccountingView, Permission::AccountingManage,
                Permission::HrView, Permission::ReportsView, Permission::AuditView,
            ],
            self::Seller => [
                Permission::ProductsView, Permission::StockView,
                Permission::SalesView, Permission::SalesManage,
            ],
            self::Storekeeper => [
                Permission::ProductsView, Permission::ProductsManage,
                Permission::StockView, Permission::StockManage,
                Permission::PurchasesView,
            ],
            self::Viewer => array_values(array_filter($all, fn (Permission $p) => str_ends_with($p->value, '.view') && $p !== Permission::AuditView)),
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /**
     * Rôles qu'un membre peut attribuer (seul un propriétaire peut nommer un autre propriétaire).
     *
     * @return list<self>
     */
    public static function assignableBy(?self $role, bool $superAdmin = false): array
    {
        if ($superAdmin || $role === self::Owner) {
            return self::cases();
        }

        return array_values(array_filter(self::cases(), fn (self $r) => $r !== self::Owner));
    }
}
