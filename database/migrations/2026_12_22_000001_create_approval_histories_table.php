<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('approval_histories')) {
            Schema::create('approval_histories', function (Blueprint $table) {
                $table->id();
                $table->string('entity_type', 40)->index(); // course, seller, service, product, business_listing
                $table->unsignedBigInteger('entity_id')->index();
                $table->string('entity_code', 60)->nullable();
                $table->string('entity_title');
                $table->string('source', 30)->default('modern');
                $table->unsignedBigInteger('seller_id')->nullable()->index();
                $table->string('seller_name')->nullable();
                $table->string('seller_code', 60)->nullable();
                $table->string('action', 20)->index(); // approved, rejected
                $table->text('reason')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('action_at')->useCurrent()->index();
                $table->unsignedBigInteger('admin_id')->nullable()->index();
                $table->string('admin_name')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_histories');
    }
};
