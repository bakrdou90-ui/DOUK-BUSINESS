<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7 : comptabilité générale SYSCOHADA (plan de comptes, journaux, écritures équilibrées et immuables).
 * Non destructive : tables créées si absentes, colonne ajoutée si absente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ledger_accounts')) {
            Schema::create('ledger_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('code', 20);
                $table->string('name');
                $table->unsignedTinyInteger('class');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code']);
            });
        }

        if (! Schema::hasTable('journals')) {
            Schema::create('journals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('code', 10);
                $table->string('name');
                $table->timestamps();

                $table->unique(['company_id', 'code']);
            });
        }

        if (! Schema::hasTable('journal_entries')) {
            Schema::create('journal_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('journal_id')->constrained()->restrictOnDelete();
                $table->string('number', 40);
                $table->date('entry_date');
                $table->string('label');
                $table->string('reference', 100)->nullable();
                $table->nullableMorphs('source');
                $table->foreignId('reversed_entry_id')->nullable()->comment('Écriture contre-passée par celle-ci')->constrained('journal_entries')->nullOnDelete();
                $table->decimal('total', 15, 2)->default(0);
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'number']);
                $table->index(['company_id', 'entry_date']);
            });
        }

        if (! Schema::hasTable('journal_lines')) {
            Schema::create('journal_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
                $table->foreignId('ledger_account_id')->constrained()->restrictOnDelete();
                $table->string('label')->nullable();
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('credit', 15, 2)->default(0);
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();

                $table->index('ledger_account_id');
            });
        }

        if (Schema::hasTable('transaction_categories') && ! Schema::hasColumn('transaction_categories', 'ledger_code')) {
            Schema::table('transaction_categories', function (Blueprint $table) {
                $table->string('ledger_code', 20)->nullable()->after('direction')->comment('Compte comptable SYSCOHADA');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transaction_categories', 'ledger_code')) {
            Schema::table('transaction_categories', fn (Blueprint $table) => $table->dropColumn('ledger_code'));
        }
        foreach (['journal_lines', 'journal_entries', 'journals', 'ledger_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
