<?php

namespace Tests\Feature\Inventory;

use App\Enums\CompanyRole;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductImportExportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('produits.csv', $content);
    }

    public function test_template_and_export_are_excel_friendly(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->create(['company_id' => $company->id, 'name' => '=HYPERLINK("http://x")', 'sale_price' => 1500.5]);

        $template = $this->get('/products/import/template');
        $template->assertOk();
        $this->assertStringStartsWith("\xEF\xBB\xBFRéférence;Désignation;", $template->streamedContent());

        $export = $this->get('/products/export')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $export, 'Les formules doivent être neutralisées.');
        $this->assertStringContainsString('1500,5', $export);
    }

    public function test_import_creates_and_updates_products(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->create(['company_id' => $company->id, 'sku' => 'RIZ-25', 'name' => 'Ancien nom', 'sale_price' => 100]);

        $file = $this->csv(
            "Référence;Désignation;Type;Catégorie;Unité;Code-barres;Prix d'achat;Prix de vente;TVA;Seuil d'alerte;Stock initial\n".
            "riz-25;Riz parfumé 25 kg;Produit;Alimentation;sac;;12 500;15 000;18;10;99\n".
            ";Huile 5 L;Produit;Alimentation;bidon;600123;5200;6500,50;18;5;12\n".
            ";Livraison;Service;Services;course;;0;2000;0;0;\n"
        );

        $this->post('/products/import', ['file' => $file])
            ->assertRedirect('/products')
            ->assertSessionHas('status', 'Import terminé : 2 produit(s) créé(s), 1 mis à jour.');

        $rice = Product::where('sku', 'RIZ-25')->firstOrFail();
        $this->assertSame('Riz parfumé 25 kg', $rice->name);
        $this->assertSame('15000.00', $rice->sale_price);
        $this->assertEquals(0, $rice->stockTotal(), 'Le stock initial ne s\'applique pas aux produits existants.');

        $oil = Product::where('name', 'Huile 5 L')->firstOrFail();
        $this->assertSame('6500.50', $oil->sale_price);
        $this->assertEquals(12, $oil->stockTotal());
        $this->assertFalse(Product::where('name', 'Livraison')->firstOrFail()->track_stock);
        $this->assertSame(2, Category::count());
    }

    public function test_import_is_all_or_nothing_with_line_numbers(): void
    {
        $this->actingAsMember(CompanyRole::Owner);

        $file = $this->csv("Désignation;Prix de vente\nProduit valide;1000\n;500\nAutre;abc\n");

        $this->post('/products/import', ['file' => $file])
            ->assertSessionHas('error')
            ->assertSessionHas('import_errors', fn ($errors) => array_keys($errors) === [3, 4]);

        $this->assertSame(0, Product::count());
    }

    public function test_import_accepts_comma_separated_files_and_rejects_bad_files(): void
    {
        $this->actingAsMember(CompanyRole::Owner);

        $this->post('/products/import', ['file' => $this->csv("Designation,Prix de vente\nCafé,2500\n")])->assertSessionHasNoErrors();
        $this->assertTrue(Product::where('name', 'Café')->exists());

        $this->post('/products/import', ['file' => $this->csv("Nom;Prix\nX;1\n")])->assertSessionHas('import_errors');
        $this->post('/products/import', ['file' => UploadedFile::fake()->image('photo.png')])->assertSessionHasErrors('file');
    }

    public function test_seller_cannot_import(): void
    {
        $this->actingAsMember(CompanyRole::Seller);

        $this->get('/products/import')->assertForbidden();
        $this->post('/products/import', ['file' => $this->csv("Désignation\nX\n")])->assertForbidden();
        $this->get('/products/export')->assertOk();
    }

    public function test_stock_movements_export(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $this->post('/products', ['name' => 'Ciment', 'type' => 'product', 'unit' => 'sac', 'sale_price' => 1, 'track_stock' => 1, 'is_active' => 1, 'initial_stock' => 7]);

        $csv = $this->get('/stock/movements/export')->streamedContent();

        $this->assertStringContainsString('Ciment;"Dépôt principal";Entrée;7;7', $csv);
    }
}
