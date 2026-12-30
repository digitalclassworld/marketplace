<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'customer_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('customer_code', 32)->nullable()->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'customer_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['customer_code']);
                $table->dropColumn('customer_code');
            });
        }
    }
};
