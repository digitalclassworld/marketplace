<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoRedirect extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'seo_redirects.active_map.v1';

    protected $table = 'seo_redirects';

    protected $fillable = [
        'source_path',
        'target_url',
        'status_code',
        'hits',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'hits'        => 'integer',
        'is_active'   => 'boolean',
    ];

    public static function normalizePath(string $path): string
    {
        $clean = '/' . ltrim(trim($path), '/');
        return strlen($clean) > 1 ? rtrim($clean, '/') : $clean;
    }

    public static function activeMap(): array
    {
        try {
            if (!Schema::hasTable('seo_redirects')) {
                return [];
            }

            return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
                return self::where('is_active', true)
                    ->get(['id', 'source_path', 'target_url', 'status_code'])
                    ->keyBy(fn ($r) => self::normalizePath((string) $r->source_path))
                    ->map(fn ($r) => [
                        'id'          => $r->id,
                        'target_url'  => $r->target_url,
                        'status_code' => in_array((int) $r->status_code, [301, 302], true) ? (int) $r->status_code : 301,
                    ])
                    ->all();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
