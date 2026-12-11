{{-- Une ligne de document commercial. $i = index (ou __INDEX__ pour le modèle), $row = valeurs, $priceField = sale_price | purchase_price --}}
@php($plainNum = fn ($v) => $v === null || $v === '' ? '' : (is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 3, ',', ''), '0'), ',') : $v))
<tr data-line>
    <td data-label="Produit">
        <select name="lines[{{ $i }}][product_id]" class="input" data-line-product aria-label="Produit">
            <option value="">— Ligne libre —</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-unit="{{ $product->unit }}"
                        data-price="{{ (float) $product->{$priceField ?? 'sale_price'} }}" data-tax="{{ (float) $product->tax_rate }}"
                        @selected((string) ($row['product_id'] ?? '') === (string) $product->id)>{{ $product->sku }} — {{ $product->name }}</option>
            @endforeach
        </select>
    </td>
    <td data-label="Désignation">
        <input type="text" name="lines[{{ $i }}][description]" value="{{ $row['description'] ?? '' }}" maxlength="255" @class(['input', 'is-invalid' => $errors->has("lines.$i.description")]) data-line-description aria-label="Désignation">
        @error("lines.$i.description")<p class="field-error">{{ $message }}</p>@enderror
    </td>
    <td data-label="Quantité">
        <input type="text" name="lines[{{ $i }}][quantity]" value="{{ $plainNum($row['quantity'] ?? 1) }}" inputmode="decimal" @class(['input', 'is-invalid' => $errors->has("lines.$i.quantity")]) data-line-quantity aria-label="Quantité">
        @error("lines.$i.quantity")<p class="field-error">{{ $message }}</p>@enderror
    </td>
    <td data-label="Unité"><input type="text" name="lines[{{ $i }}][unit]" value="{{ $row['unit'] ?? '' }}" maxlength="20" class="input" data-line-unit aria-label="Unité"></td>
    <td data-label="Prix unit. HT">
        <input type="text" name="lines[{{ $i }}][unit_price]" value="{{ $plainNum($row['unit_price'] ?? '') }}" inputmode="decimal" @class(['input', 'is-invalid' => $errors->has("lines.$i.unit_price")]) data-line-price aria-label="Prix unitaire HT">
        @error("lines.$i.unit_price")<p class="field-error">{{ $message }}</p>@enderror
    </td>
    <td data-label="Remise %">
        <input type="text" name="lines[{{ $i }}][discount_rate]" value="{{ $plainNum($row['discount_rate'] ?? 0) }}" inputmode="decimal" @class(['input', 'is-invalid' => $errors->has("lines.$i.discount_rate")]) data-line-discount aria-label="Remise en pourcentage">
    </td>
    <td data-label="TVA %">
        <input type="text" name="lines[{{ $i }}][tax_rate]" value="{{ $plainNum($row['tax_rate'] ?? 0) }}" inputmode="decimal" @class(['input', 'is-invalid' => $errors->has("lines.$i.tax_rate")]) data-line-tax aria-label="TVA en pourcentage">
    </td>
    <td data-label="Total HT" class="text-right nowrap" data-line-total>—</td>
    <td class="actions"><button type="button" class="btn btn-link btn-sm" data-remove-line aria-label="Supprimer la ligne" title="Supprimer la ligne">✕</button></td>
</tr>
