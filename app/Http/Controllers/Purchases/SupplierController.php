<?php

namespace App\Http\Controllers\Purchases;

use App\Actions\Sales\SavePartner;
use App\Http\Controllers\Sales\PartnerController;
use App\Http\Requests\Sales\PartnerRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends PartnerController
{
    protected function model(): string
    {
        return Supplier::class;
    }

    protected function labels(): array
    {
        return ['route' => 'suppliers', 'title' => 'Fournisseurs', 'singular' => 'fournisseur', 'new' => 'Nouveau fournisseur', 'the' => 'le fournisseur'];
    }

    public function show(Supplier $supplier): View
    {
        return $this->showPartner($supplier);
    }

    public function edit(Supplier $supplier): View
    {
        return $this->editPartner($supplier);
    }

    public function update(PartnerRequest $request, Supplier $supplier, SavePartner $action): RedirectResponse
    {
        return $this->updatePartner($request, $supplier, $action);
    }

    public function destroy(Supplier $supplier, SavePartner $action): RedirectResponse
    {
        return $this->destroyPartner($supplier, $action);
    }
}
