<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7 : ressources humaines (employés, congés, cotisations, bulletins de paie).
 * Non destructive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('first_name');
                $table->string('last_name');
                $table->string('job_title')->nullable();
                $table->string('department')->nullable();
                $table->string('contract_type', 20)->default('cdi');
                $table->date('hired_on')->nullable();
                $table->date('left_on')->nullable();
                $table->decimal('base_salary', 15, 2)->default(0)->comment('Salaire de base mensuel');
                $table->decimal('leave_days_per_month', 5, 2)->default(2)->comment('Congés acquis par mois');
                $table->string('phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('address')->nullable();
                $table->date('birth_date')->nullable();
                $table->string('id_number', 50)->nullable()->comment('N° CNI / passeport');
                $table->string('social_security_number', 50)->nullable()->comment('N° IPRES / CSS');
                $table->string('bank_account', 60)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['company_id', 'code']);
            });
        }

        if (! Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
                $table->string('type', 20);
                $table->date('starts_on');
                $table->date('ends_on');
                $table->decimal('days', 5, 1);
                $table->string('status', 20)->default('pending');
                $table->text('reason')->nullable();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->string('decision_note')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status']);
            });
        }

        if (! Schema::hasTable('payroll_contributions')) {
            Schema::create('payroll_contributions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('kind', 10)->default('social')->comment('social = organisme social, tax = impôt retenu');
                $table->decimal('employee_rate', 6, 3)->default(0);
                $table->decimal('employer_rate', 6, 3)->default(0);
                $table->decimal('ceiling', 15, 2)->nullable()->comment('Plafond mensuel de la base');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payslips')) {
            Schema::create('payslips', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->string('number', 40)->nullable();
                $table->string('period', 7)->comment('AAAA-MM');
                $table->string('status', 20)->default('draft');
                $table->decimal('base_salary', 15, 2)->default(0);
                $table->decimal('overtime', 15, 2)->default(0);
                $table->decimal('bonuses', 15, 2)->default(0);
                $table->decimal('allowances', 15, 2)->default(0)->comment('Indemnités non soumises (transport…)');
                $table->decimal('advances', 15, 2)->default(0)->comment('Avances et retenues diverses');
                $table->decimal('gross', 15, 2)->default(0);
                $table->decimal('employee_contributions', 15, 2)->default(0);
                $table->decimal('employer_contributions', 15, 2)->default(0);
                $table->decimal('income_tax', 15, 2)->default(0);
                $table->decimal('net_pay', 15, 2)->default(0);
                $table->json('details')->nullable()->comment('Détail des cotisations');
                $table->text('notes')->nullable();
                $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamp('validated_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'period']);
            });
        }

        if (Schema::hasTable('payments') && ! Schema::hasColumn('payments', 'employee_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreignId('employee_id')->nullable()->after('supplier_id')->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payments', 'employee_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('employee_id');
            });
        }
        foreach (['payslips', 'payroll_contributions', 'leave_requests', 'employees'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
