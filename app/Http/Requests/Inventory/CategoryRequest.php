<?php

namespace App\Http\Requests\Inventory;

use App\Models\Category;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category ? $this->user()->can('update', $category) : $this->user()->can('create', Category::class);
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->where('company_id', $companyId)->ignore($category)],
            'description' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->where('company_id', $companyId), Rule::notIn(array_filter([$category?->id]))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'parent_id' => 'catégorie parente'];
    }
}
