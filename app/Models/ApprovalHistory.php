<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ApprovalHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_type',
        'entity_id',
        'entity_code',
        'entity_title',
        'source',
        'seller_id',
        'seller_name',
        'seller_code',
        'action',
        'reason',
        'submitted_at',
        'action_at',
        'admin_id',
        'admin_name',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'action_at'    => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'seller_id');
    }

    public static function ensureTableExists(): void
    {
        if (Schema::hasTable('approval_histories')) {
            return;
        }

        try {
            Schema::create('approval_histories', function (Blueprint $table) {
                $table->id();
                $table->string('entity_type', 40)->index();
                $table->unsignedBigInteger('entity_id')->index();
                $table->string('entity_code', 60)->nullable();
                $table->string('entity_title');
                $table->string('source', 30)->default('modern');
                $table->unsignedBigInteger('seller_id')->nullable()->index();
                $table->string('seller_name')->nullable();
                $table->string('seller_code', 60)->nullable();
                $table->string('action', 20)->index();
                $table->text('reason')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('action_at')->useCurrent()->index();
                $table->unsignedBigInteger('admin_id')->nullable()->index();
                $table->string('admin_name')->nullable();
                $table->timestamps();
            });
        } catch (\Throwable $e) {
        }
    }

    public static function recordDecision(array $data): void
    {
        static::ensureTableExists();
        if (!Schema::hasTable('approval_histories')) {
            return;
        }

        try {
            $admin = Auth::user();
            static::create([
                'entity_type'  => $data['entity_type'],
                'entity_id'    => (int) ($data['entity_id'] ?? 0),
                'entity_code'  => $data['entity_code'] ?? null,
                'entity_title' => $data['entity_title'] ?? 'Untitled',
                'source'       => $data['source'] ?? 'modern',
                'seller_id'    => $data['seller_id'] ?? null,
                'seller_name'  => $data['seller_name'] ?? null,
                'seller_code'  => $data['seller_code'] ?? null,
                'action'       => strtolower((string) ($data['action'] ?? 'approved')),
                'reason'       => $data['reason'] ?? null,
                'submitted_at' => $data['submitted_at'] ?? null,
                'action_at'    => $data['action_at'] ?? now(),
                'admin_id'     => $data['admin_id'] ?? ($admin?->id),
                'admin_name'   => $data['admin_name'] ?? ($admin?->name ?? 'Super Admin'),
            ]);
        } catch (\Throwable $e) {
        }
    }
}
