<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminRbacService
{
    protected static bool $tablesReady = false;

    /**
     * Canonical permission modules for Admin Roles & Staff RBAC.
     *
     * @return array<string, array{label: string, short: string, icon: string}>
     */
    public static function permissionCatalog(): array
    {
        return [
            'dashboard' => ['label' => 'Dashboard Overview', 'short' => 'Dashboard', 'icon' => 'fa-gauge-high'],
            'users'     => ['label' => 'Users & Members', 'short' => 'Users', 'icon' => 'fa-users'],
            'sellers'   => ['label' => 'Sellers & Approvals', 'short' => 'Sellers', 'icon' => 'fa-store'],
            'catalog'   => ['label' => 'Courses, Services, Products & Listings', 'short' => 'Catalog', 'icon' => 'fa-layer-group'],
            'orders'    => ['label' => 'Orders & Bookings', 'short' => 'Orders', 'icon' => 'fa-bag-shopping'],
            'finance'   => ['label' => 'Payments, Payouts & Refunds', 'short' => 'Finance', 'icon' => 'fa-wallet'],
            'marketing' => ['label' => 'Banners, Coupons & Leads', 'short' => 'Marketing', 'icon' => 'fa-bullhorn'],
            'reviews'   => ['label' => 'Reviews & Ratings', 'short' => 'Reviews', 'icon' => 'fa-star'],
            'messages'  => ['label' => 'Messages & Support', 'short' => 'Messages', 'icon' => 'fa-comments'],
            'cms'       => ['label' => 'Blog, CMS & Notifications', 'short' => 'CMS', 'icon' => 'fa-newspaper'],
            'seo'       => ['label' => 'SEO & Traffic', 'short' => 'SEO', 'icon' => 'fa-magnifying-glass-chart'],
            'platform'  => ['label' => 'App, Website, Modules & API', 'short' => 'Platform', 'icon' => 'fa-sliders'],
            'reports'   => ['label' => 'Reports & Analytics', 'short' => 'Reports', 'icon' => 'fa-chart-line'],
            'settings'  => ['label' => 'General Settings', 'short' => 'Settings', 'icon' => 'fa-gear'],
            'roles'     => ['label' => 'Roles & Staff Permissions', 'short' => 'Roles', 'icon' => 'fa-shield-halved'],
        ];
    }

    /**
     * Ensure RBAC tables exist and default roles are seeded idempotently.
     */
    public static function ensureTables(): void
    {
        try {
            if (!Schema::hasTable('admin_roles')) {
                Schema::create('admin_roles', function (Blueprint $table) {
                    $table->id();
                    $table->string('slug', 80)->unique();
                    $table->string('name', 120);
                    $table->string('description', 500)->nullable();
                    $table->string('badge', 30)->default('primary');
                    $table->text('permissions')->nullable();
                    $table->boolean('is_system')->default(false);
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('admin_role_assignments')) {
                Schema::create('admin_role_assignments', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->unique();
                    $table->string('role_slug', 80)->default('admin');
                    $table->text('custom_permissions')->nullable();
                    $table->timestamps();
                });
            }

            if (DB::table('admin_roles')->count() === 0) {
                $allPerms = array_keys(static::permissionCatalog());
                $now = now();
                DB::table('admin_roles')->insert([
                    [
                        'slug'        => 'superadmin',
                        'name'        => 'Super Administrator',
                        'description' => 'Unrestricted access to all marketplace modules, financials, CMS, settings, and staff management.',
                        'badge'       => 'danger',
                        'permissions' => json_encode($allPerms),
                        'is_system'   => true,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ],
                    [
                        'slug'        => 'catalog_manager',
                        'name'        => 'Operations & Catalog Manager',
                        'description' => 'Reviews and moderates seller courses, services, coaching institutes, and products.',
                        'badge'       => 'primary',
                        'permissions' => json_encode(['dashboard', 'sellers', 'catalog', 'reviews', 'marketing']),
                        'is_system'   => false,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ],
                    [
                        'slug'        => 'finance_officer',
                        'name'        => 'Finance & Accounts Officer',
                        'description' => 'Reviews transaction ledgers, authorizes seller bank payouts, and handles refund claims.',
                        'badge'       => 'success',
                        'permissions' => json_encode(['dashboard', 'orders', 'finance', 'reports']),
                        'is_system'   => false,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ],
                    [
                        'slug'        => 'support_executive',
                        'name'        => 'Customer Support Executive',
                        'description' => 'Handles live customer chats, support ticket resolutions, and dispute mediation.',
                        'badge'       => 'info',
                        'permissions' => json_encode(['dashboard', 'users', 'messages', 'reviews', 'marketing']),
                        'is_system'   => false,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            // Non-fatal fallback
        }
    }

    /**
     * Get all roles with decoded permissions arrays.
     */
    public static function getRoles(): Collection
    {
        static::ensureTables();
        try {
            return DB::table('admin_roles')
                ->orderByDesc('is_system')
                ->orderBy('id')
                ->get()
                ->map(function ($r) {
                    $decoded = json_decode((string) ($r->permissions ?? '[]'), true);
                    $r->permissions_list = is_array($decoded) ? array_values(array_filter($decoded)) : [];
                    return $r;
                });
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Get keyed role assignment map indexed by user_id.
     *
     * @return array<int, array{role_slug: string, custom_permissions: ?array}>
     */
    public static function getAssignmentsMap(): array
    {
        static::ensureTables();
        try {
            $rows = DB::table('admin_role_assignments')->get();
            $map = [];
            foreach ($rows as $row) {
                $custom = $row->custom_permissions !== null
                    ? json_decode((string) $row->custom_permissions, true)
                    : null;
                $map[(int) $row->user_id] = [
                    'role_slug'          => (string) $row->role_slug,
                    'custom_permissions' => is_array($custom) ? array_values($custom) : null,
                ];
            }
            return $map;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Resolve effective permission keys for a given user.
     *
     * @return array<int, string>
     */
    public static function effectivePermissionsForUser(User $user): array
    {
        $allKeys = array_keys(static::permissionCatalog());
        if ($user->isSuperAdmin()) {
            return $allKeys;
        }

        static::ensureTables();
        try {
            $assignment = DB::table('admin_role_assignments')->where('user_id', $user->id)->first();
            if (!$assignment) {
                return $allKeys;
            }
            if ($assignment->custom_permissions !== null) {
                $custom = json_decode((string) $assignment->custom_permissions, true);
                if (is_array($custom)) {
                    return array_values(array_intersect($allKeys, $custom));
                }
            }
            if ($assignment->role_slug === 'superadmin') {
                return $allKeys;
            }
            $role = DB::table('admin_roles')->where('slug', $assignment->role_slug)->first();
            if ($role) {
                $rolePerms = json_decode((string) ($role->permissions ?? '[]'), true);
                if (is_array($rolePerms)) {
                    return array_values(array_intersect($allKeys, $rolePerms));
                }
            }
        } catch (\Throwable $e) {
        }

        return $allKeys;
    }

    public static function userHasPermission(?User $user, string $permissionKey): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (!$user->isAdmin()) {
            return false;
        }
        return in_array($permissionKey, static::effectivePermissionsForUser($user), true);
    }

    public static function permissionForRoute(?string $routeName): ?string
    {
        if (!$routeName || !str_starts_with($routeName, 'admin.')) {
            return null;
        }
        if (str_starts_with($routeName, 'admin.users.')) return 'users';
        if (str_starts_with($routeName, 'admin.sellers.')) return 'sellers';
        if (str_starts_with($routeName, 'admin.catalog.') || str_starts_with($routeName, 'admin.approvals.')) return 'catalog';
        if (str_starts_with($routeName, 'admin.orders.')) return 'orders';
        if (str_starts_with($routeName, 'admin.financial.')) return 'finance';
        if (str_starts_with($routeName, 'admin.promotions.') || str_starts_with($routeName, 'admin.coupons.') || str_starts_with($routeName, 'admin.leads.')) return 'marketing';
        if (str_starts_with($routeName, 'admin.reviews.')) return 'reviews';
        if (str_starts_with($routeName, 'admin.messages.')) return 'messages';
        if (str_starts_with($routeName, 'admin.cms.') || str_starts_with($routeName, 'admin.notifications.')) return 'cms';
        if (str_starts_with($routeName, 'admin.seo.')) return 'seo';
        if (str_starts_with($routeName, 'admin.app.') || str_starts_with($routeName, 'admin.website.') || str_starts_with($routeName, 'admin.modules.') || str_starts_with($routeName, 'admin.api.')) return 'platform';
        if (str_starts_with($routeName, 'admin.reports.')) return 'reports';
        if (str_starts_with($routeName, 'admin.settings.')) return 'settings';
        if (str_starts_with($routeName, 'admin.roles.') || str_starts_with($routeName, 'admin.activity.')) return 'roles';
        if ($routeName === 'admin.dashboard') return 'dashboard';

        return null;
    }
}
