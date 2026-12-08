<?php

namespace App\Actions\Inventory;

use App\Exceptions\BusinessRuleException;
use App\Models\Warehouse;

class SaveWarehouse
{
    public function create(array $data): Warehouse
    {
        return Warehouse::create($this->normalize($data));
    }

    public function update(Warehouse $warehouse, array $data): Warehouse
    {
        $data = $this->normalize($data);

        if ($warehouse->is_default && ! $data['is_default']) {
            throw new BusinessRuleException('Choisissez un autre dépôt par défaut plutôt que de retirer celui-ci.', 'is_default');
        }
        if ($warehouse->is_default && ! $data['is_active']) {
            throw new BusinessRuleException('Le dépôt par défaut ne peut pas être désactivé.', 'is_active');
        }
        if (! $data['is_active'] && $warehouse->stockLevels()->where('quantity', '!=', 0)->exists()) {
            throw new BusinessRuleException('Ce dépôt contient du stock : transférez-le avant de le désactiver.', 'is_active');
        }

        $warehouse->update($data);

        return $warehouse;
    }

    private function normalize(array $data): array
    {
        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? true) || $data['is_default'];

        return $data;
    }
}
