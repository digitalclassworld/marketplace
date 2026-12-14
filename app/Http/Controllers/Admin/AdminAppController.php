<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppFeature;
use App\Models\AppSetting;
use App\Models\Course;
use App\Models\Product;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Support\PersistentUpload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAppController extends Controller
{
    /**
     * Display the App Management studio.
     */
    public function index(Request $request): View
    {
        $allowedPlatforms = ['android', 'ios', 'pwa'];
        $platform = in_array($request->query('platform'), $allowedPlatforms, true)
            ? $request->query('platform')
            : 'android';

        $allowedTabs = ['settings', 'features', 'branding', 'content', 'config', 'versions', 'users', 'analytics', 'support'];
        $activeTab = in_array($request->query('tab'), $allowedTabs, true)
            ? $request->query('tab')
            : 'settings';

        $this->ensureDefaultPlatforms();
        $this->ensureDefaultFeatures();

        $platformSettings = AppSetting::whereIn('platform', $allowedPlatforms)->get()->keyBy('platform');
        $setting = $platformSettings->get($platform) ?? $platformSettings->first();
        $features = AppFeature::orderBy('order_index')->orderBy('id')->get();
        $extraConfig = $setting ? $setting->resolvedExtraConfig() : AppSetting::defaultExtraConfig();

        $appUsers = collect();
        $userStats = ['total' => 0, 'customers' => 0, 'sellers' => 0];
        $catalogStats = ['courses' => 0, 'services' => 0, 'products' => 0];
        $recentReviews = collect();

        try {
            if (Schema::hasTable('users')) {
                $userStats['total'] = User::count();
                $userStats['customers'] = User::where('role', 'customer')->count();
                $userStats['sellers'] = User::where('role', 'seller')->count();
                $appUsers = User::latest()->take(10)->get(['id', 'name', 'email', 'role', 'city', 'created_at']);
            }
            if (Schema::hasTable('courses')) {
                $catalogStats['courses'] = Course::whereIn('status', ['approved', 'active'])->count();
            }
            if (Schema::hasTable('services')) {
                $catalogStats['services'] = Service::whereIn('status', ['approved', 'active'])->count();
            }
            if (Schema::hasTable('products')) {
                $catalogStats['products'] = Product::whereIn('status', ['approved', 'active'])->count();
            }
            if (Schema::hasTable('reviews')) {
                $recentReviews = Review::latest()->take(8)->get();
            }
        } catch (\Throwable $e) {
            // Keep safe defaults
        }

        $totalDownloads = (int) ($setting->total_downloads ?? 90540);
        $activeUsers = (int) ($setting->active_users ?? max(12840, $userStats['total']));
        $activeRatio = $totalDownloads > 0 ? round(($activeUsers / $totalDownloads) * 100) : 0;

        $kpi = [
            'total_downloads'   => number_format($totalDownloads),
            'downloads_growth'  => '+28%',
            'downloads_sub'     => 'Android, iOS & PWA installs',
            'active_users'      => number_format($activeUsers),
            'users_growth'      => '+35%',
            'users_sub'         => $activeRatio . '% engagement ratio',
            'rating'            => number_format((float) ($setting->rating ?? 4.6), 1) . ' / 5',
            'rating_sub'        => 'Based on store & user reviews',
            'crash_rate'        => number_format((float) ($setting->crash_rate ?? 0.8), 1) . '%',
            'crash_growth'      => 'Stable',
            'crash_sub'         => 'Last 30 days',
            'current_version'   => $setting->current_version ?? 'v2.4.0',
            'version_sub'       => 'Status: ' . ($setting->status ?? 'Live'),
            'last_updated'      => $setting?->last_released_at ? $setting->last_released_at->format('d M Y') : '12 Oct 2026',
            'last_updated_time' => $setting?->last_released_at ? $setting->last_released_at->format('h:i A') : '10:30 AM',
        ];

        $releaseHistory = is_array($setting?->release_history) ? $setting->release_history : [];
        if ($releaseHistory === []) {
            $releaseHistory = [[
                'version'     => $setting->current_version ?? 'v2.4.0',
                'platform'    => $platform,
                'status'      => $setting->status ?? 'Live',
                'notes'       => $setting->release_notes ?: 'Initial production release with Courses, Services, Products & Business Directory.',
                'released_at' => ($setting?->last_released_at ?: now())->format('d M Y, h:i A'),
            ]];
        }

        return view('admin.app.index', [
            'setting'          => $setting,
            'platformSettings' => $platformSettings,
            'platform'         => $platform,
            'activeTab'        => $activeTab,
            'features'         => $features,
            'extraConfig'      => $extraConfig,
            'releaseHistory'   => $releaseHistory,
            'appUsers'         => $appUsers,
            'userStats'        => $userStats,
            'catalogStats'     => $catalogStats,
            'recentReviews'    => $recentReviews,
            'kpi'              => $kpi,
        ]);
    }

    /**
     * Update Basic App Information.
     */
    public function updateInfo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform'          => 'required|in:android,ios,pwa',
            'app_name'          => 'required|string|max:50',
            'package_name'      => 'nullable|string|max:100',
            'bundle_id'         => 'nullable|string|max:100',
            'description'       => 'nullable|string|max:200',
            'short_description' => 'nullable|string|max:80',
        ]);

        $setting = AppSetting::firstOrCreate(['platform' => $validated['platform']]);
        $setting->update($validated);

        return redirect()->route('admin.app.index', [
            'platform' => $validated['platform'],
            'tab'      => $request->input('redirect_tab', 'settings'),
        ])->with('success', 'App information and configuration updated successfully!');
    }

    /**
     * Update App Icons, Screenshots & Branding Colors.
     */
    public function updateAssets(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform'          => 'required|in:android,ios,pwa',
            'icon_url'          => 'nullable|string|max:500',
            'splash_url'        => 'nullable|string|max:500',
            'login_screen_url'  => 'nullable|string|max:500',
            'home_screen_url'   => 'nullable|string|max:500',
            'primary_color'     => 'nullable|string|max:20',
            'accent_color'      => 'nullable|string|max:20',
            'icon_file'         => 'nullable|image|max:4096',
            'splash_file'       => 'nullable|image|max:4096',
            'login_screen_file' => 'nullable|image|max:4096',
            'home_screen_file'  => 'nullable|image|max:4096',
        ]);

        $setting = AppSetting::firstOrCreate(['platform' => $validated['platform']]);

        $iconUrl = $request->hasFile('icon_file')
            ? PersistentUpload::storePublic($request->file('icon_file'), 'uploads/app_assets')
            : ($validated['icon_url'] ?? $setting->icon_url);
        $splashUrl = $request->hasFile('splash_file')
            ? PersistentUpload::storePublic($request->file('splash_file'), 'uploads/app_assets')
            : ($validated['splash_url'] ?? $setting->splash_url);
        $loginUrl = $request->hasFile('login_screen_file')
            ? PersistentUpload::storePublic($request->file('login_screen_file'), 'uploads/app_assets')
            : ($validated['login_screen_url'] ?? $setting->login_screen_url);
        $homeUrl = $request->hasFile('home_screen_file')
            ? PersistentUpload::storePublic($request->file('home_screen_file'), 'uploads/app_assets')
            : ($validated['home_screen_url'] ?? $setting->home_screen_url);

        $extra = $setting->resolvedExtraConfig();
        if (!empty($validated['primary_color'])) {
            $extra['primary_color'] = $validated['primary_color'];
        }
        if (!empty($validated['accent_color'])) {
            $extra['accent_color'] = $validated['accent_color'];
        }

        $setting->update(AppSetting::filterExistingColumns([
            'icon_url'         => $iconUrl,
            'splash_url'       => $splashUrl,
            'login_screen_url' => $loginUrl,
            'home_screen_url'  => $homeUrl,
            'extra_config'     => $extra,
        ]));

        return redirect()->route('admin.app.index', [
            'platform' => $validated['platform'],
            'tab'      => $request->input('redirect_tab', 'branding'),
        ])->with('success', 'App icons, mockups, and branding updated successfully!');
    }

    /**
     * Update Store Links, Remote App Config, Content Banner, Support Contacts, or Metrics.
     */
    public function updateConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform'          => 'required|in:android,ios,pwa',
            'redirect_tab'      => 'nullable|string|max:30',
            'play_store_url'    => 'nullable|string|max:300',
            'app_store_url'     => 'nullable|string|max:300',
            'pwa_url'           => 'nullable|string|max:300',
            'min_supported_ver' => 'nullable|string|max:30',
            'hero_banner_title' => 'nullable|string|max:120',
            'hero_banner_cta'   => 'nullable|string|max:40',
            'announcement_text' => 'nullable|string|max:240',
            'featured_limit'    => 'nullable|integer|min:2|max:20',
            'support_email'     => 'nullable|string|max:120',
            'support_phone'     => 'nullable|string|max:40',
            'support_whatsapp'  => 'nullable|string|max:40',
            'support_website'   => 'nullable|string|max:200',
            'total_downloads'   => 'nullable|integer|min:0',
            'active_users'      => 'nullable|integer|min:0',
            'rating'            => 'nullable|numeric|min:1|max:5',
            'crash_rate'        => 'nullable|numeric|min:0|max:100',
        ]);

        $setting = AppSetting::firstOrCreate(['platform' => $validated['platform']]);
        $extra = $setting->resolvedExtraConfig();

        foreach ([
            'play_store_url',
            'app_store_url',
            'pwa_url',
            'min_supported_ver',
            'hero_banner_title',
            'hero_banner_cta',
            'announcement_text',
            'featured_limit',
            'support_email',
            'support_phone',
            'support_whatsapp',
            'support_website',
        ] as $field) {
            if ($request->exists($field)) {
                $extra[$field] = $request->input($field);
            }
        }

        if ($request->has('has_config_toggles')) {
            $extra['force_update'] = $request->boolean('force_update');
            $extra['maintenance_mode'] = $request->boolean('maintenance_mode');
            $extra['push_notifications'] = $request->boolean('push_notifications');
            $extra['offline_downloads'] = $request->boolean('offline_downloads');
        }

        $updatePayload = ['extra_config' => $extra];
        foreach (['total_downloads', 'active_users', 'rating', 'crash_rate'] as $metric) {
            if ($request->filled($metric)) {
                $updatePayload[$metric] = $validated[$metric];
            }
        }

        $setting->update(AppSetting::filterExistingColumns($updatePayload));

        return redirect()->route('admin.app.index', [
            'platform' => $validated['platform'],
            'tab'      => $request->input('redirect_tab', 'config'),
        ])->with('success', 'App configuration and live API settings saved!');
    }

    /**
     * Create a new App Feature / Module.
     */
    public function storeFeature(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform'    => 'nullable|string',
            'name'        => 'required|string|max:60',
            'description' => 'nullable|string|max:140',
            'icon'        => 'nullable|string|max:50',
            'color'       => 'nullable|string|max:20',
            'order_index' => 'nullable|integer|min:0|max:999',
            'platforms'   => 'nullable|array',
        ]);

        $baseKey = Str::slug($validated['name'], '_');
        $key = $baseKey ?: 'module_' . time();
        if (AppFeature::where('key', $key)->exists()) {
            $key .= '_' . rand(10, 99);
        }

        AppFeature::create([
            'key'         => $key,
            'name'        => $validated['name'],
            'description' => $validated['description'] ?: 'Mobile app module',
            'icon'        => $validated['icon'] ?: 'fa-shapes',
            'color'       => $validated['color'] ?: '#0066ff',
            'is_enabled'  => true,
            'order_index' => $validated['order_index'] ?? ((int) AppFeature::max('order_index') + 1),
            'platforms'   => $validated['platforms'] ?: ['android', 'ios', 'pwa'],
        ]);

        return redirect()->route('admin.app.index', [
            'platform' => $request->input('platform', 'android'),
            'tab'      => $request->input('redirect_tab', 'features'),
        ])->with('success', "Module '{$validated['name']}' added to the mobile app!");
    }

    /**
     * Update an existing App Feature / Module configuration.
     */
    public function updateFeature(Request $request, int $id): RedirectResponse
    {
        $feature = AppFeature::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:60',
            'description' => 'nullable|string|max:140',
            'icon'        => 'nullable|string|max:50',
            'color'       => 'nullable|string|max:20',
            'order_index' => 'nullable|integer|min:0|max:999',
            'platforms'   => 'nullable|array',
        ]);

        $feature->update([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? $feature->description,
            'icon'        => $validated['icon'] ?: $feature->icon,
            'color'       => $validated['color'] ?: $feature->color,
            'order_index' => $validated['order_index'] ?? $feature->order_index,
            'platforms'   => $validated['platforms'] ?: ['android', 'ios', 'pwa'],
            'is_enabled'  => $request->has('has_enabled_field') ? $request->boolean('is_enabled') : $feature->is_enabled,
        ]);

        return redirect()->route('admin.app.index', [
            'platform' => $request->input('platform', 'android'),
            'tab'      => $request->input('redirect_tab', 'features'),
        ])->with('success', "Module '{$feature->name}' updated successfully!");
    }

    /**
     * Toggle individual feature module on/off in real-time.
     */
    public function toggleFeature(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $feature = AppFeature::findOrFail($id);
        $feature->is_enabled = !$feature->is_enabled;
        $feature->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'    => true,
                'feature_id' => $feature->id,
                'key'        => $feature->key,
                'is_enabled' => $feature->is_enabled,
                'message'    => "Feature '{$feature->name}' is now " . ($feature->is_enabled ? 'enabled' : 'disabled') . '.',
            ]);
        }

        return redirect()->back()->with('success', "Feature '{$feature->name}' updated.");
    }

    /**
     * Delete an App Feature / Module.
     */
    public function destroyFeature(Request $request, int $id): RedirectResponse
    {
        $feature = AppFeature::findOrFail($id);
        $name = $feature->name;
        $feature->delete();

        return redirect()->route('admin.app.index', [
            'platform' => $request->input('platform', 'android'),
            'tab'      => $request->input('redirect_tab', 'features'),
        ])->with('success', "Module '{$name}' removed.");
    }

    /**
     * Schedule or Publish a new App release version.
     */
    public function publishVersion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform'    => 'required|in:android,ios,pwa',
            'version'     => 'nullable|string|max:30',
            'action_type' => 'nullable|in:schedule,publish',
            'notes'       => 'nullable|string|max:1000',
        ]);

        $setting = AppSetting::firstOrCreate(['platform' => $validated['platform']]);

        $newVersion = $validated['version'] ?: 'v2.4.1';
        $isSchedule = ($validated['action_type'] ?? 'publish') === 'schedule';
        $status = $isSchedule ? 'Scheduled' : 'Live';
        $notes = $validated['notes'] ?? 'Performance improvements and marketplace stability updates.';

        $history = is_array($setting->release_history) ? $setting->release_history : [];
        array_unshift($history, [
            'version'     => $newVersion,
            'platform'    => $validated['platform'],
            'status'      => $status,
            'notes'       => $notes,
            'released_at' => Carbon::now()->format('d M Y, h:i A'),
        ]);
        $history = array_slice($history, 0, 15);

        $setting->update(AppSetting::filterExistingColumns([
            'current_version'  => $newVersion,
            'last_released_at' => Carbon::now(),
            'status'           => $status,
            'release_notes'    => $notes,
            'release_history'  => $history,
        ]));

        return redirect()->route('admin.app.index', [
            'platform' => $validated['platform'],
            'tab'      => $request->input('redirect_tab', 'settings'),
        ])->with('success', ($isSchedule ? 'Scheduled' : 'Published') . " {$newVersion} ({$status}) for " . strtoupper($setting->platform) . '!');
    }

    private function ensureDefaultPlatforms(): void
    {
        $defaults = [
            'android' => ['current_version' => 'v2.4.0', 'status' => 'Live'],
            'ios'     => ['current_version' => 'v2.4.0', 'status' => 'Live'],
            'pwa'     => ['current_version' => 'v1.8.0', 'status' => 'Beta'],
        ];

        foreach ($defaults as $plat => $meta) {
            AppSetting::firstOrCreate(
                ['platform' => $plat],
                [
                    'app_name'          => 'Digital Class',
                    'package_name'      => 'com.digitalclass.app',
                    'bundle_id'         => 'com.digitalclass.app',
                    'description'       => 'Your complete educational ecosystem - Courses, Services, Marketplace and Institute Management.',
                    'short_description' => 'Learn. Teach. Grow. All in one app - Digital Class.',
                    'current_version'   => $meta['current_version'],
                    'status'            => $meta['status'],
                    'total_downloads'   => 90540,
                    'active_users'      => 12840,
                    'rating'            => 4.6,
                    'crash_rate'        => 0.8,
                    'last_released_at'  => Carbon::parse('2026-10-12 10:30:00'),
                ]
            );
        }
    }

    private function ensureDefaultFeatures(): void
    {
        if (AppFeature::count() > 0) {
            return;
        }

        $items = [
            ['key' => 'courses', 'name' => 'Courses', 'description' => 'Video courses, notes & certification learning', 'icon' => 'fa-graduation-cap', 'color' => '#ef4444', 'order_index' => 1],
            ['key' => 'services', 'name' => 'Services', 'description' => 'Book verified agencies & education freelancers', 'icon' => 'fa-briefcase', 'color' => '#2563eb', 'order_index' => 2],
            ['key' => 'products', 'name' => 'Products', 'description' => 'Shop study laptops, books & educational gear', 'icon' => 'fa-box-open', 'color' => '#f59e0b', 'order_index' => 3],
            ['key' => 'business_listings', 'name' => 'Institutes', 'description' => 'Discover coaching institutes & local directory', 'icon' => 'fa-building', 'color' => '#0ea5e9', 'order_index' => 4],
            ['key' => 'offers', 'name' => 'Offers & Coupons', 'description' => 'Promo deals & student discount vouchers', 'icon' => 'fa-percent', 'color' => '#ec4899', 'order_index' => 5],
            ['key' => 'live', 'name' => 'Live Classes', 'description' => 'Interactive live sessions & webinars', 'icon' => 'fa-video', 'color' => '#10b981', 'order_index' => 6],
            ['key' => 'my_learning', 'name' => 'My Learning', 'description' => 'Offline downloads, lessons & progress tracking', 'icon' => 'fa-book-open', 'color' => '#6366f1', 'order_index' => 7],
            ['key' => 'certificates', 'name' => 'Certificates', 'description' => 'Verified course completion badges', 'icon' => 'fa-award', 'color' => '#eab308', 'order_index' => 8],
        ];

        foreach ($items as $item) {
            AppFeature::create(array_merge($item, [
                'is_enabled' => true,
                'platforms'  => ['android', 'ios', 'pwa'],
            ]));
        }
    }
}
