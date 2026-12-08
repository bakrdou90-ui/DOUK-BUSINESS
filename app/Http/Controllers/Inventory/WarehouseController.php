<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Inventory\SaveWarehouse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\WarehouseRequest;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Warehouse::class);

        $warehouses = Warehouse::query()
            ->withCount(['stockLevels as products_in_stock' => fn ($q) => $q->where('quantity', '>', 0)])
            ->orderByDesc('is_default')->orderBy('name')
            ->get();

        return view('inventory.warehouses.index', compact('warehouses'));
    }

    public function create(): View
    {
        $this->authorize('create', Warehouse::class);

        return view('inventory.warehouses.form', ['warehouse' => new Warehouse]);
    }

    public function store(WarehouseRequest $request, SaveWarehouse $action): RedirectResponse
    {
        $action->create($request->validated());

        return redirect()->route('warehouses.index')->with('status', 'Dépôt créé.');
    }

    public function edit(Warehouse $warehouse): View
    {
        $this->authorize('update', $warehouse);

        return view('inventory.warehouses.form', compact('warehouse'));
    }

    public function update(WarehouseRequest $request, Warehouse $warehouse, SaveWarehouse $action): RedirectResponse
    {
        $action->update($warehouse, $request->validated());

        return redirect()->route('warehouses.index')->with('status', 'Dépôt mis à jour.');
    }
}
