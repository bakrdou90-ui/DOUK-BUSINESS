<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 : catégories, dépôts, produits, niveaux et mouvements de stock.
 * Toutes les tables sont rattachées à une entreprise (company_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->string('name', 120);
                $table->string('description')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'name']);
            });
        }

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('code', 20);
                $table->string('address')->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code']);
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
                $table->string('type', 20)->default('product');
                $table->string('sku', 50);
                $table->string('barcode', 64)->nullable();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('unit', 20)->default('unité');
                $table->decimal('purchase_price', 15, 2)->default(0);
                $table->decimal('sale_price', 15, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(0);
                $table->decimal('min_stock', 15, 3)->default(0)->comment('Seuil d\'alerte');
                $table->boolean('track_stock')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['company_id', 'sku']);
                $table->index(['company_id', 'barcode']);
                $table->index(['company_id', 'name']);
            });
        }

        if (! Schema::hasTable('stock_levels')) {
            Schema::create('stock_levels', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
                $table->decimal('quantity', 15, 3)->default(0);
                $table->timestamps();

                $table->unique(['product_id', 'warehouse_id']);
            });
        }

        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('type', 20);
                $table->decimal('quantity', 15, 3)->comment('Positif = entrée, négatif = sortie');
                $table->decimal('balance_after', 15, 3);
                $table->decimal('unit_cost', 15, 2)->nullable();
                $table->string('reference', 100)->nullable();
                $table->string('note')->nullable();
                $table->nullableMorphs('source'); // Lien futur vers une vente, un achat…
                $table->timestamp('created_at')->useCurrent();

                $table->index(['company_id', 'created_at']);
                $table->index(['product_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('products');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('categories');
    }
};
