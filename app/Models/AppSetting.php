<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    use HasFactory;

    protected $table = 'app_settings';

    protected $fillable = [
        'platform',
        'app_name',
        'package_name',
        'bundle_id',
        'description',
        'short_description',
        'current_version',
        'status',
        'icon_url',
        'splash_url',
        'login_screen_url',
        'home_screen_url',
        'total_downloads',
        'active_users',
        'rating',
        'crash_rate',
        'last_released_at',
        'release_notes',
        'release_history',
        'extra_config',
    ];

    protected $casts = [
        'last_released_at' => 'datetime',
        'total_downloads'  => 'integer',
        'active_users'     => 'integer',
        'rating'           => 'float',
        'crash_rate'       => 'float',
        'release_history'  => 'array',
        'extra_config'     => 'array',
    ];

    public static function defaultExtraConfig(): array
    {
        return [
            'play_store_url'      => 'https://play.google.com/store',
            'app_store_url'       => 'https://apps.apple.com',
            'pwa_url'             => url('/'),
            'min_supported_ver'   => 'v1.0.0',
            'force_update'        => false,
            'maintenance_mode'    => false,
            'push_notifications'  => true,
            'offline_downloads'   => true,
            'primary_color'       => '#0066ff',
            'accent_color'        => '#f59e0b',
            'hero_banner_title'   => 'Learn New Skills, Build a Better Future',
            'hero_banner_cta'     => 'Explore Courses',
            'announcement_text'   => '',
            'featured_limit'      => 6,
            'support_email'       => 'support@digitalclassworldin.com',
            'support_phone'       => '+91 91738 60404',
            'support_whatsapp'    => '+91 91738 60404',
            'support_website'     => 'https://web.digitalclassworld.in',
        ];
    }

    public function resolvedExtraConfig(): array
    {
        return array_merge(
            self::defaultExtraConfig(),
            is_array($this->extra_config) ? $this->extra_config : []
        );
    }

    public static function filterExistingColumns(array $attributes): array
    {
        if (!Schema::hasTable('app_settings')) {
            return [];
        }

        $columns = array_flip(Schema::getColumnListing('app_settings'));

        return array_intersect_key($attributes, $columns);
    }
}

