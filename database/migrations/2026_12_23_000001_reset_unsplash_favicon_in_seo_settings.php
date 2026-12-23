<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seo_settings') && Schema::hasColumn('seo_settings', 'favicon_url')) {
            DB::table('seo_settings')
                ->where('favicon_url', 'like', '%unsplash.com%')
                ->update(['favicon_url' => '/images/favicon.png']);
        }
    }

    public function down(): void
    {
    }
};
