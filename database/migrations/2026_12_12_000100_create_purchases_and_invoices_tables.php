<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5 : commandes fournisseurs, réceptions, factures clients / fournisseurs et avoirs.
 * Non destructive : chaque table n'est créée que si elle n'existe pas.
 */
return new class extends Migration
{
    private function lineColumns(Blueprint $table): void
    {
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
    }

    public function up(): void
    {
        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('number', 40);
                $table->string('status', 30)->default('draft');
                $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
                $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->date('ordered_on');
                $table->date('expected_on')->nullable();
                $table->string('supplier_reference', 100)->nullable();
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('tax_total', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'number']);
                $table->index(['company_id', 'status']);
            });
        }

        if (! Schema::hasTable('purchase_order_lines')) {
            Schema::create('purchase_order_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
                $this->lineColumns($table);
                $table->decimal('received_quantity', 15, 3)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('receipts')) {
            Schema::create('receipts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('number', 40);
                $table->string('status', 20)->default('validated');
                $table->foreignId('purchase_order_id')->constrained()->restrictOnDelete();
                $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->date('received_on');
                $table->string('delivery_note', 100)->nullable()->comment('N° du bon de livraison du fournisseur');
                $table->text('notes')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'number']);
            });
        }

        if (! Schema::hasTable('receipt_lines')) {
            Schema::create('receipt_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('receipt_id')->constrained()->cascadeOnDelete();
                $table->foreignId('purchase_order_line_id')->constrained()->restrictOnDelete();
                $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
                $table->string('description');
                $table->string('unit', 20)->nullable();
                $table->decimal('quantity', 15, 3);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('kind', 30);
                $table->string('number', 40)->nullable()->comment('Attribué à l\'émission');
                $table->string('status', 30)->default('draft');
                $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('credited_invoice_id')->nullable()->comment('Facture annulée par cet avoir')->constrained('invoices')->nullOnDelete();
                $table->foreignId('warehouse_id')->nullable()->comment('Vente comptoir : dépôt de sortie du stock')->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->date('issued_on');
                $table->date('due_on')->nullable();
                $table->string('reference', 100)->nullable()->comment('Référence client / n° de facture du fournisseur');
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('tax_total', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0);
                $table->decimal('amount_paid', 15, 2)->default(0);
                $table->boolean('stock_moved')->default(false);
                $table->text('notes')->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'kind', 'number']);
                $table->index(['company_id', 'kind', 'status']);
                $table->index(['company_id', 'due_on']);
            });
        }

        if (! Schema::hasTable('invoice_lines')) {
            Schema::create('invoice_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
                $this->lineColumns($table);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['invoice_lines', 'invoices', 'receipt_lines', 'receipts', 'purchase_order_lines', 'purchase_orders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
