<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        Gate::authorize('stock.view');

        $warehouses = Warehouse::query()
            ->withCount(['stockLevels as products_in_stock' => fn ($q) => $q->where('quantity', '>', 0)])
            ->withSum('stockLevels as total_quantity', 'quantity')
            ->orderByDesc('is_default')->orderBy('name')
            ->get();

        return view('inventory.warehouses.index', compact('warehouses'));
    }

    public function create(): View
    {
        Gate::authorize('warehouses.manage');

        return view('inventory.warehouses.form', ['warehouse' => new Warehouse(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('warehouses.manage');
        Warehouse::create($this->validated($request));

        return redirect()->route('warehouses.index')->with('status', 'Dépôt créé.');
    }

    public function edit(Warehouse $warehouse): View
    {
        Gate::authorize('warehouses.manage');

        return view('inventory.warehouses.form', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        Gate::authorize('warehouses.manage');
        $data = $this->validated($request, $warehouse);

        if ($warehouse->is_default && ! $data['is_default']) {
            return back()->withInput()->withErrors(['is_default' => 'Choisissez un autre dépôt par défaut plutôt que de retirer celui-ci.']);
        }
        if ($warehouse->is_default && ! $data['is_active']) {
            return back()->withInput()->withErrors(['is_active' => 'Le dépôt par défaut ne peut pas être désactivé.']);
        }

        $warehouse->update($data);

        return redirect()->route('warehouses.index')->with('status', 'Dépôt mis à jour.');
    }

    private function validated(Request $request, ?Warehouse $warehouse = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('warehouses', 'code')->where('company_id', app(CurrentCompany::class)->id())->ignore($warehouse)],
            'address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ], [], ['name' => 'nom', 'code' => 'code', 'address' => 'adresse']);

        $data['is_default'] = $request->boolean('is_default');
        $data['is_active'] = $request->boolean('is_active', true) || $data['is_default'];

        return $data;
    }
}
