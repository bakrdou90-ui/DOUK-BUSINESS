<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\TransactionCategoryRequest;
use App\Models\TransactionCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TransactionCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', TransactionCategory::class);

        return view('finance.categories.index', [
            'categories' => TransactionCategory::withCount('payments')->orderBy('direction')->orderBy('name')->get()->groupBy('direction'),
        ]);
    }

    public function store(TransactionCategoryRequest $request): RedirectResponse
    {
        TransactionCategory::create($request->validated());

        return back()->with('status', 'Catégorie ajoutée.');
    }

    /** Active / désactive (une catégorie utilisée n'est jamais supprimée). */
    public function toggle(TransactionCategory $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('status', $category->is_active ? 'Catégorie réactivée.' : 'Catégorie désactivée.');
    }
}
