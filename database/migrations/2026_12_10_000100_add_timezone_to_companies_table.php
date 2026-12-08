<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'timezone')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('timezone', 50)->default('Africa/Dakar')->after('currency');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'timezone')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('timezone');
            });
        }
    }
};
