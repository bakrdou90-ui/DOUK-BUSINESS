<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class ProductImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Product::class);
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'fichier'];
    }

    public function messages(): array
    {
        return ['file.mimes' => 'Le fichier doit être au format CSV (dans Excel : Fichier › Enregistrer sous › CSV).'];
    }
}
