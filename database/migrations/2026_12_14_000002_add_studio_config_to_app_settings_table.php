<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('app_settings')) {
            return;
        }

        Schema::table('app_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('app_settings', 'release_notes')) {
                $table->text('release_notes')->nullable()->after('last_released_at');
            }
            if (!Schema::hasColumn('app_settings', 'release_history')) {
                $table->json('release_history')->nullable()->after('release_notes');
            }
            if (!Schema::hasColumn('app_settings', 'extra_config')) {
                $table->json('extra_config')->nullable()->after('release_history');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('app_settings')) {
            return;
        }

        $cols = ['release_notes', 'release_history', 'extra_config'];
        $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('app_settings', $c)));
        if ($existing !== []) {
            Schema::table('app_settings', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
