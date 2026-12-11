<?php

namespace App\Http\Controllers\Purchases;

use App\Actions\Sales\SavePartner;
use App\Enums\PurchaseStatus;
use App\Http\Controllers\Sales\PartnerController;
use App\Http\Requests\Sales\PartnerRequest;
use App\Models\Customer;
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

    protected function extraShowData(Customer|Supplier $partner): array
    {
        return [
            'purchaseOrders' => $partner->purchaseOrders()->with('supplier')->latest('ordered_on')->latest('id')->limit(20)->get(),
            'invoices' => $partner->invoices()->with('supplier')->latest('issued_on')->latest('id')->limit(20)->get(),
            'supplierStats' => [
                'balance' => $partner->balance(),
                'ordered' => (float) $partner->purchaseOrders()->where('status', '!=', PurchaseStatus::Cancelled)->sum('total'),
                'orders' => $partner->purchaseOrders()->count(),
            ],
        ];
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
