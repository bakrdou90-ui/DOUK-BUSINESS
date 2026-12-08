<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('products.view');

        return view('products.categories', [
            'categories' => Category::with('parent')->withCount('products')->orderBy('name')->get(),
            'editing' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('products.manage');
        Category::create($this->validated($request));

        return back()->with('status', 'Catégorie créée.');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('products.manage');

        return view('products.categories', [
            'categories' => Category::with('parent')->withCount('products')->orderBy('name')->get(),
            'editing' => $category,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('products.manage');
        $category->update($this->validated($request, $category));

        return redirect()->route('categories.index')->with('status', 'Catégorie mise à jour.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('products.manage');

        if ($category->products()->withTrashed()->exists()) {
            return back()->with('error', 'Cette catégorie contient des produits : déplacez-les avant de la supprimer.');
        }

        $category->delete();

        return back()->with('status', 'Catégorie supprimée.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->where('company_id', $companyId)->ignore($category)],
            'description' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->where('company_id', $companyId), Rule::notIn([$category?->id])],
        ], [], ['name' => 'nom', 'parent_id' => 'catégorie parente']);
    }
}
