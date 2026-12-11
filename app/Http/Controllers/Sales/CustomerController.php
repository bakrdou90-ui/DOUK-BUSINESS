<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Sales\SavePartner;
use App\Enums\SaleType;
use App\Http\Requests\Sales\PartnerRequest;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerController extends PartnerController
{
    protected function model(): string
    {
        return Customer::class;
    }

    protected function labels(): array
    {
        return ['route' => 'customers', 'title' => 'Clients', 'singular' => 'client', 'new' => 'Nouveau client', 'the' => 'le client'];
    }

    protected function extraShowData(Customer|Supplier $partner): array
    {
        return [
            'sales' => $partner->sales()->latest('issued_on')->latest('id')->limit(20)->get(),
            'invoices' => $partner->invoices()->with('customer')->latest('issued_on')->latest('id')->limit(20)->get(),
            'stats' => [
                'balance' => $partner->balance(),
                'orders_total' => $partner->ordersTotal(),
                'orders' => $partner->sales()->where('type', SaleType::Order)->count(),
                'quotes' => $partner->sales()->where('type', SaleType::Quote)->count(),
            ],
        ];
    }

    public function show(Customer $customer): View
    {
        return $this->showPartner($customer);
    }

    public function edit(Customer $customer): View
    {
        return $this->editPartner($customer);
    }

    public function update(PartnerRequest $request, Customer $customer, SavePartner $action): RedirectResponse
    {
        return $this->updatePartner($request, $customer, $action);
    }

    public function destroy(Customer $customer, SavePartner $action): RedirectResponse
    {
        return $this->destroyPartner($customer, $action);
    }
}
