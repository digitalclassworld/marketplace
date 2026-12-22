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
        if (Schema::hasTable('seo_settings')) {
            Schema::table('seo_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('seo_settings', 'blog_title_template')) {
                    $table->string('blog_title_template')->nullable();
                }
                if (!Schema::hasColumn('seo_settings', 'blog_description_template')) {
                    $table->text('blog_description_template')->nullable();
                }
                if (!Schema::hasColumn('seo_settings', 'blog_url_template')) {
                    $table->string('blog_url_template')->nullable();
                }
                if (!Schema::hasColumn('seo_settings', 'blog_focus_keywords')) {
                    $table->text('blog_focus_keywords')->nullable();
                }
                if (!Schema::hasColumn('seo_settings', 'schema_org_name')) {
                    $table->string('schema_org_name')->nullable();
                }
                if (!Schema::hasColumn('seo_settings', 'schema_org_phone')) {
                    $table->string('schema_org_phone')->nullable();
                }
                if (!Schema::hasColumn('seo_settings', 'schema_org_email')) {
                    $table->string('schema_org_email')->nullable();
                }
                if (!Schema::hasColumn('seo_settings', 'schema_same_as')) {
                    $table->text('schema_same_as')->nullable();
                }
            });
        }

        if (!Schema::hasTable('seo_redirects')) {
            Schema::create('seo_redirects', function (Blueprint $table) {
                $table->id();
                $table->string('source_path')->index();
                $table->string('target_url');
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->unsignedBigInteger('hits')->default(0);
                $table->boolean('is_active')->default(true);
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_redirects');

        if (Schema::hasTable('seo_settings')) {
            $cols = [
                'blog_title_template',
                'blog_description_template',
                'blog_url_template',
                'blog_focus_keywords',
                'schema_org_name',
                'schema_org_phone',
                'schema_org_email',
                'schema_same_as',
            ];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('seo_settings', $c)));
            if ($existing !== []) {
                Schema::table('seo_settings', function (Blueprint $table) use ($existing) {
                    $table->dropColumn($existing);
                });
            }
        }
    }
};
