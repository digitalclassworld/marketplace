<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('post_views')) {
            try {
                Schema::table('post_views', function (Blueprint $table) {
                    $table->dropUnique('post_views_unique_daily');
                });
            } catch (\Throwable $e) {
                // Index may already be dropped
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('post_views')) {
            try {
                Schema::table('post_views', function (Blueprint $table) {
                    $table->unique(['post_id', 'viewer_hash', 'viewed_date'], 'post_views_unique_daily');
                });
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
