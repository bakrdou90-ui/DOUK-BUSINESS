<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6 : comptes de trésorerie (caisses, banques, mobile money), opérations (règlements, dépenses, virements),
 * imputation des règlements sur les factures, catégories de recettes / dépenses et taux de change.
 * Non destructive : chaque table n'est créée que si elle n'existe pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('treasury_accounts')) {
            Schema::create('treasury_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('type', 20);
                $table->char('currency', 3);
                $table->string('bank_name')->nullable();
                $table->string('account_number', 60)->nullable()->comment('RIB / IBAN ou numéro mobile money');
                $table->decimal('opening_balance', 15, 2)->default(0);
                $table->date('opened_on')->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'name']);
            });
        }

        if (! Schema::hasTable('transaction_categories')) {
            Schema::create('transaction_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('direction', 3)->comment('in = recette, out = dépense');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'direction', 'name']);
            });
        }

        if (! Schema::hasTable('exchange_rates')) {
            Schema::create('exchange_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->char('currency', 3);
                $table->decimal('rate', 18, 6)->comment('Valeur d\'une unité de la devise en monnaie de l\'entreprise');
                $table->date('valid_on');
                $table->timestamps();

                $table->unique(['company_id', 'currency', 'valid_on']);
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('number', 40);
                $table->string('kind', 30);
                $table->string('status', 20)->default('validated');
                $table->foreignId('treasury_account_id')->constrained()->restrictOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('transaction_category_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('transfer_payment_id')->nullable()->comment('Autre jambe d\'un virement')->constrained('payments')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->date('paid_on');
                $table->string('method', 20)->nullable();
                $table->decimal('amount', 15, 2)->comment('Dans la devise du compte');
                $table->char('currency', 3);
                $table->decimal('exchange_rate', 18, 6)->default(1);
                $table->decimal('amount_company', 15, 2)->comment('Contre-valeur en monnaie de l\'entreprise');
                $table->string('payee')->nullable()->comment('Bénéficiaire / payeur d\'une dépense ou recette');
                $table->string('reference', 100)->nullable()->comment('N° de chèque, de transaction…');
                $table->text('notes')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'number']);
                $table->index(['company_id', 'treasury_account_id', 'paid_on']);
                $table->index(['company_id', 'kind']);
            });
        }

        if (! Schema::hasTable('payment_allocations')) {
            Schema::create('payment_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
                $table->decimal('amount', 15, 2)->comment('En monnaie de l\'entreprise');
                $table->timestamps();

                $table->unique(['payment_id', 'invoice_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['payment_allocations', 'payments', 'exchange_rates', 'transaction_categories', 'treasury_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
