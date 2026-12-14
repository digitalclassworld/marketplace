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
        if (!Schema::hasTable('seo_settings')) {
            return;
        }

        Schema::table('seo_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('seo_settings', 'service_focus_keywords')) {
                $table->text('service_focus_keywords')->nullable()->after('service_url_template');
            }
            if (!Schema::hasColumn('seo_settings', 'product_focus_keywords')) {
                $table->text('product_focus_keywords')->nullable()->after('product_url_template');
            }
            if (!Schema::hasColumn('seo_settings', 'business_title_template')) {
                $table->string('business_title_template')->nullable()->after('product_focus_keywords');
            }
            if (!Schema::hasColumn('seo_settings', 'business_description_template')) {
                $table->text('business_description_template')->nullable()->after('business_title_template');
            }
            if (!Schema::hasColumn('seo_settings', 'business_url_template')) {
                $table->string('business_url_template')->nullable()->after('business_description_template');
            }
            if (!Schema::hasColumn('seo_settings', 'business_focus_keywords')) {
                $table->text('business_focus_keywords')->nullable()->after('business_url_template');
            }
            if (!Schema::hasColumn('seo_settings', 'category_title_template')) {
                $table->string('category_title_template')->nullable()->after('business_focus_keywords');
            }
            if (!Schema::hasColumn('seo_settings', 'category_description_template')) {
                $table->text('category_description_template')->nullable()->after('category_title_template');
            }
            if (!Schema::hasColumn('seo_settings', 'category_url_template')) {
                $table->string('category_url_template')->nullable()->after('category_description_template');
            }
            if (!Schema::hasColumn('seo_settings', 'category_focus_keywords')) {
                $table->text('category_focus_keywords')->nullable()->after('category_url_template');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('seo_settings')) {
            return;
        }

        $columns = [
            'service_focus_keywords',
            'product_focus_keywords',
            'business_title_template',
            'business_description_template',
            'business_url_template',
            'business_focus_keywords',
            'category_title_template',
            'category_description_template',
            'category_url_template',
            'category_focus_keywords',
        ];

        $existing = array_values(array_filter($columns, fn ($col) => Schema::hasColumn('seo_settings', $col)));
        if ($existing !== []) {
            Schema::table('seo_settings', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
