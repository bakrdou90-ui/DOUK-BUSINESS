<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 : clients, fournisseurs, devis et commandes clients, bons de livraison.
 * Non destructive : chaque table n'est créée que si elle n'existe pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['customers', 'suppliers'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                continue;
            }
            Schema::create($tableName, function (Blueprint $table) use ($tableName) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('type', 20)->default('company');
                $table->string('name');
                $table->string('contact_name')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email')->nullable();
                $table->string('address')->nullable();
                $table->string('city', 120)->nullable();
                $table->string('tax_id', 60)->nullable()->comment('NINEA / NIF');
                if ($tableName === 'customers') {
                    $table->decimal('credit_limit', 15, 2)->default(0)->comment('0 = pas de plafond');
                }
                $table->unsignedSmallInteger('payment_terms')->default(0)->comment('Délai de paiement en jours');
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['company_id', 'code']);
                $table->index(['company_id', 'name']);
                $table->index(['company_id', 'phone']);
            });
        }

        if (! Schema::hasTable('sales')) {
            Schema::create('sales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('type', 20);
                $table->string('number', 40);
                $table->string('status', 30)->default('draft');
                $table->foreignId('customer_id')->constrained()->restrictOnDelete();
                $table->foreignId('quote_id')->nullable()->comment('Devis d\'origine')->constrained('sales')->nullOnDelete();
                $table->foreignId('warehouse_id')->nullable()->comment('Dépôt de livraison proposé')->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->comment('Créé par')->constrained()->nullOnDelete();
                $table->date('issued_on');
                $table->date('due_on')->nullable()->comment('Devis : valable jusqu\'au ; commande : livraison prévue');
                $table->string('customer_reference', 100)->nullable()->comment('Référence du bon du client');
                $table->decimal('subtotal', 15, 2)->default(0)->comment('Total HT');
                $table->decimal('tax_total', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0)->comment('Total TTC');
                $table->text('notes')->nullable()->comment('Imprimées sur le document');
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'type', 'number']);
                $table->index(['company_id', 'type', 'status']);
                $table->index(['company_id', 'issued_on']);
            });
        }

        if (! Schema::hasTable('sale_lines')) {
            Schema::create('sale_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
                $table->unsignedSmallInteger('position')->default(0);
                $table->string('description');
                $table->string('unit', 20)->nullable();
                $table->decimal('quantity', 15, 3);
                $table->decimal('unit_price', 15, 2);
                $table->decimal('discount_rate', 5, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(0);
                $table->decimal('total_ht', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_ttc', 15, 2)->default(0);
                $table->decimal('delivered_quantity', 15, 3)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('deliveries')) {
            Schema::create('deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('number', 40);
                $table->string('status', 20)->default('validated');
                $table->foreignId('sale_id')->constrained()->restrictOnDelete();
                $table->foreignId('customer_id')->constrained()->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->date('delivered_on');
                $table->string('carrier')->nullable()->comment('Livreur / transporteur');
                $table->text('notes')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'number']);
                $table->index(['company_id', 'delivered_on']);
            });
        }

        if (! Schema::hasTable('delivery_lines')) {
            Schema::create('delivery_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('sale_line_id')->constrained()->restrictOnDelete();
                $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
                $table->string('description');
                $table->string('unit', 20)->nullable();
                $table->decimal('quantity', 15, 3);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['delivery_lines', 'deliveries', 'sale_lines', 'sales', 'suppliers', 'customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
