<?php

namespace App\Actions\Finance;

use App\Exceptions\BusinessRuleException;
use App\Models\TreasuryAccount;

class SaveTreasuryAccount
{
    public function create(array $data): TreasuryAccount
    {
        return TreasuryAccount::create($data);
    }

    /** Devise et solde d'ouverture sont figés dès qu'une opération existe (sinon l'historique serait faussé). */
    public function update(TreasuryAccount $account, array $data): TreasuryAccount
    {
        if ($account->payments()->exists()) {
            if (strtoupper($data['currency']) !== $account->currency) {
                throw new BusinessRuleException('La devise d\'un compte ayant des opérations ne peut plus changer.', 'currency');
            }
            if (round((float) ($data['opening_balance'] ?? 0), 2) !== round((float) $account->opening_balance, 2)) {
                throw new BusinessRuleException('Le solde d\'ouverture d\'un compte ayant des opérations ne peut plus changer : saisissez une opération de régularisation.', 'opening_balance');
            }
        }
        if (! ($data['is_active'] ?? true) && $account->is_default) {
            throw new BusinessRuleException('Choisissez d\'abord un autre compte par défaut avant de désactiver celui-ci.', 'is_active');
        }

        $account->update($data);

        return $account;
    }
}
