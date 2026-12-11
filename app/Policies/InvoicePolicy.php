<?php

namespace App\Policies;

use App\Enums\InvoiceKind;
use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Factures clients et avoirs : permissions « ventes » ; factures fournisseurs : permissions « achats ».
 * viewAny / create reçoivent la nature : $this->authorize('viewAny', [Invoice::class, InvoiceKind::Supplier]).
 */
class InvoicePolicy extends CompanyResourcePolicy
{
    private ?InvoiceKind $kind = null;

    protected function viewPermission(): Permission
    {
        return $this->kind?->isPurchase() ? Permission::PurchasesView : Permission::SalesView;
    }

    protected function managePermission(): Permission
    {
        return $this->kind?->isPurchase() ? Permission::PurchasesManage : Permission::SalesManage;
    }

    public function viewAny(User $user, ?InvoiceKind $kind = null): bool
    {
        return $this->withKind($kind, fn () => parent::viewAny($user));
    }

    public function create(User $user, ?InvoiceKind $kind = null): bool
    {
        return $this->withKind($kind, fn () => parent::create($user));
    }

    public function view(User $user, Model $model): bool
    {
        return $this->withKind($model->kind, fn () => parent::view($user, $model));
    }

    public function update(User $user, Model $model): bool
    {
        return $this->withKind($model->kind, fn () => parent::update($user, $model));
    }

    private function withKind(?InvoiceKind $kind, callable $check): bool
    {
        $this->kind = $kind;

        try {
            return $check();
        } finally {
            $this->kind = null;
        }
    }
}
