<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockMovementRequest;
use App\Http\Requests\Inventory\StockTransferRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockMovement::class);

        $movements = StockMovement::query()
            ->with(['product', 'warehouse', 'user'])
            ->when($request->filled('product'), fn ($q) => $q->where('product_id', $request->integer('product')))
            ->when($request->filled('warehouse'), fn ($q) => $q->where('warehouse_id', $request->integer('warehouse')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest('created_at')->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('inventory.movements.index', [
            'movements' => $movements,
            'warehouses' => Warehouse::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', StockMovement::class);

        return view('inventory.movements.create', $this->formData() + [
            'selectedProduct' => $request->integer('product') ?: null,
            'selectedType' => $request->input('type', StockMovementType::In->value),
        ]);
    }

    public function store(StockMovementRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->product_id);
        $warehouse = Warehouse::findOrFail($request->warehouse_id);

        $this->stock->record(
            $product,
            $warehouse,
            StockMovementType::from($request->type),
            (float) $request->quantity,
            $request->filled('unit_cost') ? (float) $request->unit_cost : null,
            $request->reference,
            $request->note,
        );

        return redirect()->route('products.show', $product)->with('status', 'Mouvement de stock enregistré.');
    }

    public function transferForm(Request $request): View
    {
        $this->authorize('create', StockMovement::class);

        return view('inventory.movements.transfer', $this->formData() + ['selectedProduct' => $request->integer('product') ?: null]);
    }

    public function transfer(StockTransferRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->product_id);

        $this->stock->transfer(
            $product,
            Warehouse::findOrFail($request->from_warehouse_id),
            Warehouse::findOrFail($request->to_warehouse_id),
            (float) $request->quantity,
            $request->note,
        );

        return redirect()->route('products.show', $product)->with('status', 'Transfert enregistré.');
    }

    private function formData(): array
    {
        return [
            'products' => Product::where('track_stock', true)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'unit']),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id'),
        ];
    }
}
