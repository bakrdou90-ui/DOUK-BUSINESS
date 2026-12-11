<?php

namespace App\Actions\Sales;

use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Supplier;

/**
 * Création, modification et archivage des clients et fournisseurs.
 */
class SavePartner
{
    /**
     * @template T of Customer|Supplier
     *
     * @param  class-string<T>  $class
     * @return T
     */
    public function create(string $class, array $data): Customer|Supplier
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $class::create($data);
    }

    public function update(Customer|Supplier $partner, array $data): Customer|Supplier
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['code'] = ($data['code'] ?? null) ?: $partner->code;
        $partner->update($data);

        return $partner;
    }

    /**
     * Un client ayant des documents est conservé (désactivation) ; sinon il est archivé.
     */
    public function archive(Customer|Supplier $partner): void
    {
        if ($partner instanceof Customer && ($partner->sales()->exists() || $partner->invoices()->exists())) {
            throw new BusinessRuleException('Ce client a des devis, commandes ou factures : désactivez-le plutôt que de l\'archiver.');
        }
        if ($partner instanceof Supplier && ($partner->purchaseOrders()->exists() || $partner->invoices()->exists())) {
            throw new BusinessRuleException('Ce fournisseur a des commandes ou factures : désactivez-le plutôt que de l\'archiver.');
        }

        $partner->delete();
    }
}
