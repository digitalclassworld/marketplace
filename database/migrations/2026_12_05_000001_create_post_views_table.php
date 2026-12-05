<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('post_views')) {
            Schema::create('post_views', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('post_id')->index();
                $table->string('viewer_hash', 64);
                $table->date('viewed_date');
                $table->timestamps();

                $table->unique(['post_id', 'viewer_hash', 'viewed_date'], 'post_views_unique_daily');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_views');
    }
};
