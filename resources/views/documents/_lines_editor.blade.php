{{-- Éditeur de lignes (le formulaire parent porte data-sale-form). Variables : $rows, $document, $products, $priceField --}}
<section class="card">
    <h3 class="card-title">Lignes</h3>
    @error('lines')<div class="alert alert-danger">{{ $message }}</div>@enderror

    <div class="table-wrapper">
        <table class="table lines-table" data-lines>
            <thead>
                <tr>
                    <th class="col-product">Produit</th>
                    <th>Désignation</th>
                    <th class="col-num">Quantité</th>
                    <th class="col-unit">Unité</th>
                    <th class="col-num">Prix unit. HT</th>
                    <th class="col-small">Remise %</th>
                    <th class="col-small">TVA %</th>
                    <th class="col-num text-right">Total HT</th>
                    <th><span class="sr-only">Supprimer</span></th>
                </tr>
            </thead>
            <tbody data-lines-body>
                @foreach ($rows as $i => $row)
                    @include('documents._line', ['i' => $i, 'row' => $row, 'priceField' => $priceField])
                @endforeach
            </tbody>
        </table>
    </div>
    <template data-line-template>
        @include('documents._line', ['i' => '__INDEX__', 'row' => [], 'priceField' => $priceField])
    </template>
    <button type="button" class="btn btn-light btn-sm" data-add-line>+ Ajouter une ligne</button>

    <dl class="totals">
        <dt>Total HT</dt><dd data-total="subtotal">{{ App\Support\Format::money($document->subtotal ?? 0) }}</dd>
        <dt>TVA</dt><dd data-total="tax">{{ App\Support\Format::money($document->tax_total ?? 0) }}</dd>
        <dt class="grand">Total TTC</dt><dd class="grand" data-total="total">{{ App\Support\Format::money($document->total ?? 0) }}</dd>
    </dl>
</section>
