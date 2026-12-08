<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Inventory\DeleteCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return $this->page();
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return back()->with('status', 'Catégorie créée.');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return $this->page($category);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('categories.index')->with('status', 'Catégorie mise à jour.');
    }

    public function destroy(Category $category, DeleteCategory $action): RedirectResponse
    {
        $this->authorize('delete', $category);
        $action->handle($category);

        return back()->with('status', 'Catégorie supprimée.');
    }

    private function page(?Category $editing = null): View
    {
        return view('products.categories', [
            'categories' => Category::with('parent')->withCount('products')->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }
}
