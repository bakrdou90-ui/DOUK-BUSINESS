<?php

namespace App\Actions\Inventory;

use App\Exceptions\BusinessRuleException;
use App\Models\Category;

class DeleteCategory
{
    public function handle(Category $category): void
    {
        if ($category->products()->withTrashed()->exists()) {
            throw new BusinessRuleException('Cette catégorie contient des produits : déplacez-les avant de la supprimer.');
        }

        $category->delete();
    }
}
