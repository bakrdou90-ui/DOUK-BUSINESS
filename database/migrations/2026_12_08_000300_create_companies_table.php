<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('legal_name')->nullable();
                $table->string('slug')->unique();
                $table->string('tax_id', 50)->nullable()->comment('NIF / numéro fiscal');
                $table->string('registration_number', 50)->nullable()->comment('RCCM / registre du commerce');
                $table->string('email')->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('address')->nullable();
                $table->string('city', 100)->nullable();
                $table->string('country', 2)->nullable();
                $table->string('currency', 3)->default('XOF');
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('company_user')) {
            Schema::create('company_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('role', 20)->default('viewer');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'user_id']);
            });
        }

        if (! Schema::hasColumn('users', 'current_company_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('current_company_id')->nullable()->after('locale')->constrained('companies')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'current_company_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('current_company_id');
            });
        }
        Schema::dropIfExists('company_user');
        Schema::dropIfExists('companies');
    }
};
